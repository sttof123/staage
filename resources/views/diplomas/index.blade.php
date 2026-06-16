<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Diplômes générés') }}</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($diplomas->isEmpty())
                    <p class="text-sm text-gray-500">Aucun diplôme généré.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="py-2 pr-4">Référence</th>
                                    <th class="py-2 pr-4">Lauréat</th>
                                    <th class="py-2 pr-4">Modèle</th>
                                    <th class="py-2 pr-4">Généré par</th>
                                    <th class="py-2 pr-4">Date</th>
                                    <th class="py-2 pr-4"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($diplomas as $diploma)
                                    <tr class="border-b last:border-0">
                                        <td class="py-2 pr-4 font-mono text-xs">{{ $diploma->reference }}</td>
                                        <td class="py-2 pr-4">{{ $diploma->student->full_name }}</td>
                                        <td class="py-2 pr-4">{{ $diploma->template->name }}</td>
                                        <td class="py-2 pr-4">{{ optional($diploma->generator)->name ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $diploma->created_at->format('d/m/Y') }}</td>
                                        <td class="py-2 pr-4 flex gap-3">
                                            <a href="{{ route('diplomas.show', $diploma) }}" class="text-indigo-600 hover:underline">Voir</a>
                                            <a href="{{ route('diplomas.download', $diploma) }}" class="text-gray-600 hover:underline">PDF</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $diplomas->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
