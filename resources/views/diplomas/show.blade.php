<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Diplôme') }} — {{ $diploma->reference }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div class="text-sm text-gray-600">
                        <span class="font-medium">{{ $diploma->student->full_name }}</span> —
                        {{ $diploma->template->name }}
                        @if ($diploma->mention) — Mention {{ $diploma->mention }} @endif
                    </div>
                    <div class="flex gap-3">
                        <a href="{{ route('diplomas.preview', $diploma) }}" target="_blank"
                           class="inline-flex items-center px-4 py-2 bg-gray-100 text-gray-800 text-sm font-semibold rounded-md hover:bg-gray-200">
                            Imprimer / Ouvrir
                        </a>
                        <a href="{{ route('diplomas.download', $diploma) }}"
                           class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                            Télécharger le PDF
                        </a>
                    </div>
                </div>

                <div class="border rounded overflow-hidden" style="height: 75vh;">
                    <iframe src="{{ route('diplomas.preview', $diploma) }}" class="w-full h-full" title="Aperçu du diplôme"></iframe>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
