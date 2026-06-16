<div>
    <x-input-label for="name" value="Nom du modèle" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                  :value="old('name', $template?->name)" required placeholder="Licence en Informatique" />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="level" value="Niveau" />
        <x-text-input id="level" name="level" type="text" class="mt-1 block w-full"
                      :value="old('level', $template?->level)" placeholder="Licence / Master" />
        <x-input-error :messages="$errors->get('level')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="field" value="Filière / Spécialité" />
        <x-text-input id="field" name="field" type="text" class="mt-1 block w-full"
                      :value="old('field', $template?->field)" placeholder="Informatique" />
        <x-input-error :messages="$errors->get('field')" class="mt-2" />
    </div>
</div>

<div>
    <x-input-label for="view" value="Vue (template PDF)" />
    <select id="view" name="view" required
            class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        @foreach ($views as $view)
            <option value="{{ $view }}" @selected(old('view', $template?->view) === $view)>{{ $view }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('view')" class="mt-2" />
</div>

<div>
    <x-input-label for="description" value="Description (optionnel)" />
    <textarea id="description" name="description" rows="3"
              class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $template?->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

<label class="inline-flex items-center">
    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
           @checked(old('is_active', $template?->is_active ?? true)) >
    <span class="ms-2 text-sm text-gray-600">Modèle actif (disponible pour la génération)</span>
</label>
