<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Lauréats') }}</h2>
            <a href="{{ route('cin.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                + Nouveau (CIN)
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($students->isEmpty())
                    <p class="text-sm text-gray-500">Aucun lauréat enregistré.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="py-2 pr-4">Nom complet</th>
                                    <th class="py-2 pr-4">N° CIN</th>
                                    <th class="py-2 pr-4">Naissance</th>
                                    <th class="py-2 pr-4">Diplômes</th>
                                    <th class="py-2 pr-4"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($students as $student)
                                    <tr class="border-b last:border-0">
                                        <td class="py-2 pr-4 font-medium">{{ $student->full_name }}</td>
                                        <td class="py-2 pr-4">{{ $student->cin_number ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ optional($student->birth_date)->format('d/m/Y') ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $student->diplomas_count }}</td>
                                        <td class="py-2 pr-4 flex gap-3">
                                            <a href="{{ route('students.show', $student) }}" class="text-indigo-600 hover:underline">Voir</a>
                                            <a href="{{ route('students.edit', $student) }}" class="text-gray-600 hover:underline">Modifier</a>
                                            <form method="POST" action="{{ route('students.destroy', $student) }}"
                                                  onsubmit="return confirm('Supprimer ce lauréat ?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-red-600 hover:underline">Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $students->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
