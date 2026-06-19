<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Services\CinOcrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CinUploadController extends Controller
{
    public function __construct(private CinOcrService $ocr) {}

    /**
     * Step 1: show the CIN upload (drag & drop) screen.
     */
    public function create(): View
    {
        return view('cin.upload');
    }

    /**
     * Step 2: store the image, run Tesseract OCR, create a draft student
     * and redirect to the validation / mapping screen.
     */
    public function store(Request $request): RedirectResponse
    {
       $req = $request->validate([
            'cin_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'cin_firstname' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cin_lastname' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cin_birthdate' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cin_birthplace' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        // Stocker l'image complète
        $path = $request->file('cin_image')->store('cin', 'public');
        
        // Stocker les zones OCR si présentes (Zonal OCR)
        $zonePaths = [];
        foreach (['firstname', 'lastname', 'birthdate', 'birthplace'] as $zone) {
            if ($request->hasFile("cin_{$zone}")) {
                $zonePaths[$zone] = $request->file("cin_{$zone}")->store('cin/zones', 'public');
                \Log::info("Zone {$zone} reçue: " . $zonePaths[$zone]);
            } else {
                \Log::warning("Zone {$zone} non reçue");
            }
        }

        \Log::info("Nombre de zones reçues: " . count($zonePaths));

        // Utiliser le Zonal OCR si les zones sont disponibles, sinon OCR global
        if (count($zonePaths) === 4) {
            \Log::info("Utilisation du Zonal OCR");
            $fields = $this->ocr->extractZonalText($zonePaths);
            $rawText = json_encode($fields, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            \Log::info("Résultats Zonal OCR: " . $rawText);
        } else {
            \Log::info("Utilisation de l'OCR global (zones manquantes)");
            $absolute = Storage::disk('public')->path($path);
            $rawText = $this->ocr->extractText($absolute);
            $fields = $this->ocr->parseFields($rawText);
            \Log::info("Résultats OCR global: " . json_encode($fields));
        }

        $student = Student::create([
            'first_name' => $fields['first_name'] ?? '',
            'last_name' => $fields['last_name'] ?? '',
            'birth_date' => $fields['birth_date'] ?? null,
            'birth_place' => $fields['birth_place'] ?? null,
            'cin_number' => $fields['cin_number'] ?? null,
            'cin_image_path' => $path,
            'ocr_raw_text' => $rawText,
            'created_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('students.edit', $student)
            ->with('status', 'OCR terminé. Vérifiez et corrigez les informations extraites.');
    }
}
