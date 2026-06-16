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
        $request->validate([
            'cin_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $path = $request->file('cin_image')->store('cin', 'public');
        $absolute = Storage::disk('public')->path($path);

        $rawText = $this->ocr->extractText($absolute);
        $fields = $this->ocr->parseFields($rawText);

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
