<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Modèles de diplômes') }}</h2>
            <a href="{{ route('admin.templates.create') }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700">
                + Nouveau modèle
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                @if ($templates->isEmpty())
                    <p class="text-sm text-gray-500">Aucun modèle. Créez-en un pour permettre la génération de diplômes.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="text-left text-gray-500 border-b">
                                    <th class="py-2 pr-4">Nom</th>
                                    <th class="py-2 pr-4">Niveau</th>
                                    <th class="py-2 pr-4">Filière</th>
                                    <th class="py-2 pr-4">Vue</th>
                                    <th class="py-2 pr-4">Actif</th>
                                    <th class="py-2 pr-4">Diplômes</th>
                                    <th class="py-2 pr-4"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($templates as $template)
                                    <tr class="border-b last:border-0">
                                        <td class="py-2 pr-4 font-medium">{{ $template->name }}</td>
                                        <td class="py-2 pr-4">{{ $template->level ?? '—' }}</td>
                                        <td class="py-2 pr-4">{{ $template->field ?? '—' }}</td>
                                        <td class="py-2 pr-4 font-mono text-xs">{{ $template->view }}</td>
                                        <td class="py-2 pr-4">
                                            <span class="px-2 py-0.5 rounded text-xs {{ $template->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">
                                                {{ $template->is_active ? 'Oui' : 'Non' }}
                                            </span>
                                        </td>
                                        <td class="py-2 pr-4">{{ $template->diplomas_count }}</td>
                                        <td class="py-2 pr-4 flex gap-3">
                                            <a href="{{ route('admin.templates.edit', $template) }}" class="text-indigo-600 hover:underline">Modifier</a>
                                            <form method="POST" action="{{ route('admin.templates.destroy', $template) }}"
                                                  onsubmit="return confirm('Supprimer ce modèle ?');">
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

                    <div class="mt-4">{{ $templates->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
