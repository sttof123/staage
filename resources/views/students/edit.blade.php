<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Validation des données OCR') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Left: original CIN image --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">CIN d'origine</h3>
                    @if ($student->cin_image_path)
                        <img src="{{ Storage::url($student->cin_image_path) }}" alt="CIN"
                             class="w-full rounded border">
                    @else
                        <p class="text-sm text-gray-500">Aucune image disponible.</p>
                    @endif

                    @if ($student->ocr_raw_text)
                        <details class="mt-4">
                            <summary class="text-sm text-gray-600 cursor-pointer">Texte brut détecté par l'OCR</summary>
                            <pre class="mt-2 text-xs bg-gray-50 p-3 rounded border overflow-x-auto whitespace-pre-wrap">{{ $student->ocr_raw_text }}</pre>
                        </details>
                    @endif
                </div>

                {{-- Right: OCR-prefilled form --}}
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Informations extraites</h3>
                    <p class="text-sm text-gray-500 mb-4">Vérifiez et corrigez les champs avant d'enregistrer.</p>

                    <form method="POST" action="{{ route('students.update', $student) }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <x-input-label for="last_name" value="Nom" />
                            <x-text-input id="last_name" name="last_name" type="text" class="mt-1 block w-full"
                                          :value="old('last_name', $student->last_name)" required />
                            <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="first_name" value="Prénom" />
                            <x-text-input id="first_name" name="first_name" type="text" class="mt-1 block w-full"
                                          :value="old('first_name', $student->first_name)" required />
                            <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="birth_date" value="Date de naissance" />
                            <x-text-input id="birth_date" name="birth_date" type="date" class="mt-1 block w-full"
                                          :value="old('birth_date', optional($student->birth_date)->format('Y-m-d'))" />
                            <x-input-error :messages="$errors->get('birth_date')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="birth_place" value="Lieu de naissance" />
                            <x-text-input id="birth_place" name="birth_place" type="text" class="mt-1 block w-full"
                                          :value="old('birth_place', $student->birth_place)" />
                            <x-input-error :messages="$errors->get('birth_place')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="cin_number" value="Numéro de CIN" />
                            <x-text-input id="cin_number" name="cin_number" type="text" class="mt-1 block w-full"
                                          :value="old('cin_number', $student->cin_number)" />
                            <x-input-error :messages="$errors->get('cin_number')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <a href="{{ route('cin.create') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                            <x-primary-button>Enregistrer les informations</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
