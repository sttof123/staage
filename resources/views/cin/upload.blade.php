<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Nouveau diplôme — Téléverser une CIN') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <x-flash />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 mb-6">
                    Glissez-déposez ou sélectionnez la photo / le scan de la Carte d'Identité Nationale.
                    Le système lira automatiquement les informations (Nom, Prénom, Date de naissance, etc.)
                    grâce à l'OCR.
                </p>

                <form method="POST" action="{{ route('cin.store') }}" enctype="multipart/form-data"
                      x-data="cinUpload()" @submit="loading = true">
                    @csrf

                    <div
                        class="border-2 border-dashed rounded-lg p-8 text-center transition"
                        :class="dragging ? 'border-indigo-500 bg-indigo-50' : 'border-gray-300'"
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="handleDrop($event)"
                        @click="$refs.file.click()"
                        role="button"
                    >
                        <input type="file" name="cin_image" accept="image/*" class="hidden" x-ref="file" @change="handleChange($event)">

                        <template x-if="!preview">
                            <div>
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <p class="mt-2 text-sm text-gray-600">Cliquez ou glissez une image ici</p>
                                <p class="text-xs text-gray-400">JPG, PNG, WEBP — max 8 Mo</p>
                            </div>
                        </template>

                        <template x-if="preview">
                            <img :src="preview" alt="Aperçu CIN" class="mx-auto max-h-72 rounded shadow">
                        </template>
                    </div>

                    <x-input-error :messages="$errors->get('cin_image')" class="mt-2" />

                    <div class="mt-6 flex items-center justify-between">
                        <span class="text-sm text-gray-500" x-text="fileName"></span>
                        <button type="submit"
                                class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white text-sm font-semibold rounded-md hover:bg-indigo-700 disabled:opacity-50"
                                :disabled="loading || !preview">
                            <svg x-show="loading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="loading ? 'Analyse OCR en cours…' : 'Analyser la CIN'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function cinUpload() {
            return {
                dragging: false,
                preview: null,
                fileName: '',
                loading: false,
                handleDrop(e) {
                    this.dragging = false;
                    const file = e.dataTransfer.files[0];
                    if (file) {
                        this.$refs.file.files = e.dataTransfer.files;
                        this.show(file);
                    }
                },
                handleChange(e) {
                    const file = e.target.files[0];
                    if (file) this.show(file);
                },
                show(file) {
                    this.fileName = file.name;
                    this.preview = URL.createObjectURL(file);
                },
            };
        }
    </script>
</x-app-layout>
