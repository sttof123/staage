<?php

namespace App\Services;

use thiagoalessio\TesseractOCR\TesseractOCR;

class CinOcrService
{
    /**
     * Run OCR on a CIN image and return the raw recognized text.
     */
    public function extractText(string $absolutePath): string
    {
        $preprocessed = $this->preprocess($absolutePath);

        try {
            $ocr = new TesseractOCR($preprocessed);
            $ocr->lang(...explode('+', config('ocr.lang', 'fra+eng')));
            $text = $ocr->run();
        } catch (\Throwable $e) {
            report($e);
            $text = '';
        } finally {
            if ($preprocessed !== $absolutePath && file_exists($preprocessed)) {
                @unlink($preprocessed);
            }
        }

        return $text ?? '';
    }

    /**
     * Optional image preprocessing (grayscale + contrast) via GD to improve OCR.
     * Returns the path of a temporary processed image, or the original path on failure.
     */
    public function preprocess(string $absolutePath): string
    {
        if (! extension_loaded('gd')) {
            return $absolutePath;
        }

        $info = @getimagesize($absolutePath);
        if ($info === false) {
            return $absolutePath;
        }

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($absolutePath),
            IMAGETYPE_PNG => @imagecreatefrompng($absolutePath),
            IMAGETYPE_GIF => @imagecreatefromgif($absolutePath),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolutePath) : false,
            default => false,
        };

        if ($image === false || $image === null) {
            return $absolutePath;
        }

        imagefilter($image, IMG_FILTER_GRAYSCALE);
        imagefilter($image, IMG_FILTER_CONTRAST, -20);

        $tmp = tempnam(sys_get_temp_dir(), 'cin_').'.png';
        imagepng($image, $tmp);
        imagedestroy($image);

        return $tmp;
    }

    /**
     * Parse the raw OCR text into structured CIN fields.
     *
     * @return array{first_name:?string,last_name:?string,birth_date:?string,birth_place:?string,cin_number:?string}
     */
    public function parseFields(string $text): array
    {
        $fields = [
            'first_name' => null,
            'last_name' => null,
            'birth_date' => null,
            'birth_place' => null,
            'cin_number' => null,
        ];

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text))));

        // CIN number: Moroccan CINs are usually 1-2 letters followed by 5-7 digits.
        if (preg_match('/\b([A-Z]{1,2}\s?\d{4,7})\b/u', $text, $m)) {
            $fields['cin_number'] = strtoupper(str_replace(' ', '', $m[1]));
        }

        // Birth date: dd.mm.yyyy / dd/mm/yyyy / dd-mm-yyyy
        if (preg_match('/\b(\d{2})[.\/\-](\d{2})[.\/\-](\d{4})\b/', $text, $m)) {
            $fields['birth_date'] = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        foreach ($lines as $i => $line) {
            $upper = mb_strtoupper($line);

            // Birth place markers (FR/EN)
            if (preg_match('/(N(É|E)\s*(À|A)|BORN IN|LIEU)/u', $upper)) {
                $candidate = trim(preg_replace('/.*(N(É|E)\s*(À|A)|BORN IN|LIEU)\s*:?/u', '', $line));
                if ($candidate !== '') {
                    $fields['birth_place'] = $this->cleanName($candidate);
                }
            }
        }

        // Heuristic for names: take the two longest uppercase alpha lines that look like names.
        $nameCandidates = [];
        foreach ($lines as $line) {
            $clean = $this->cleanName($line);
            if ($clean === '') {
                continue;
            }
            // a name line is mostly letters and spaces, 2+ chars, no digits
            if (preg_match('/^[\p{L}\s\'\-]{2,}$/u', $clean) && ! preg_match('/(ROYAUME|MAROC|CARTE|NATIONALE|IDENTIT|KINGDOM|MOROCCO|VALABLE|VALID)/iu', $clean)) {
                $nameCandidates[] = $clean;
            }
        }

        if (isset($nameCandidates[0])) {
            $fields['last_name'] = $nameCandidates[0];
        }
        if (isset($nameCandidates[1])) {
            $fields['first_name'] = $nameCandidates[1];
        }

        return $fields;
    }

    private function cleanName(string $value): string
    {
        $value = preg_replace('/[^\p{L}\s\'\-]/u', ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value);

        return trim($value);
    }
}
