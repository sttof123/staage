<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tableau de bord') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <x-flash />

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @php
                    $cards = [
                        ['label' => 'Lauréats', 'value' => $stats['students'], 'color' => 'text-indigo-600'],
                        ['label' => 'Diplômes générés', 'value' => $stats['diplomas'], 'color' => 'text-emerald-600'],
                        ['label' => 'Modèles actifs', 'value' => $stats['templates'], 'color' => 'text-amber-600'],
                        ['label' => 'Utilisateurs', 'value' => $stats['users'], 'color' => 'text-rose-600'],
                    ];
                @endphp
                @foreach ($cards as $card)
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <div class="text-sm font-medium text-gray-500">{{ $card['label'] }}</div>
                        <div class="mt-2 text-3xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</div>
                    </div>
                @endforeach
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Démarrer</h3>
                    <a href="{{ route('cin.create') }}"
                       class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                        + Nouveau diplôme (scanner une CIN)
                    </a>
                </div>
                <p class="text-sm text-gray-600">
                    Téléversez la photo d'une Carte d'Identité Nationale. Le système extrait automatiquement
                    les informations par OCR (Tesseract), vous les validez, puis vous générez le diplôme en PDF.
                </p>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Diplômes récents</h3>
                @if ($recentDiplomas->isEmpty())
                    <p class="text-sm text-gray-500">Aucun diplôme généré pour le moment.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="py-2 pr-4">Référence</th>
                                    <th class="py-2 pr-4">Lauréat</th>
                                    <th class="py-2 pr-4">Modèle</th>
                                    <th class="py-2 pr-4">Date</th>
                                    <th class="py-2 pr-4"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentDiplomas as $diploma)
                                    <tr class="border-b last:border-0">
                                        <td class="py-2 pr-4 font-mono text-xs">{{ $diploma->reference }}</td>
                                        <td class="py-2 pr-4">{{ $diploma->student->full_name }}</td>
                                        <td class="py-2 pr-4">{{ $diploma->template->name }}</td>
                                        <td class="py-2 pr-4">{{ $diploma->created_at->format('d/m/Y') }}</td>
                                        <td class="py-2 pr-4">
                                            <a href="{{ route('diplomas.show', $diploma) }}" class="text-indigo-600 hover:underline">Voir</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
