@if ($tab === 'documentacion')
    @php
        $documentacion = \App\Filament\Resources\Proyectos\ProyectoResource::getUrl('documentacion', ['record' => $this->record]);
        $readme = $this->record->readme;
        $paginas = $this->record->paginas()->where('es_readme', false)->get();
    @endphp

    {{-- README Y PÁGINAS --}}
    <x-filament::section>

        <x-slot name="heading">
            README
        </x-slot>

        <x-slot name="afterHeader">
            <x-filament::button tag="a" :href="$documentacion" size="sm">
                Abrir la documentación
            </x-filament::button>
        </x-slot>

        @if (filled($readme?->contenido))
            <div class="fi-prose documento max-w-none">
                {{ \App\Support\Markdown::render($readme->contenido) }}
            </div>
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Este proyecto todavía no tiene README.
            </p>
        @endif

        @if ($paginas->isNotEmpty())
            <div class="mt-6 border-t border-gray-200 pt-4 dark:border-white/10">
                <h3 class="mb-2 text-sm font-semibold">Páginas</h3>
                <ul class="space-y-1 text-sm">
                    @foreach ($paginas as $pagina)
                        <li>
                            <x-filament::link :href="$documentacion.'?pagina='.$pagina->id">
                                {{ $pagina->titulo }}
                            </x-filament::link>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

    </x-filament::section>

    {{-- ENLACES Y MANUALES --}}
    <x-filament::section>

        <x-slot name="heading">
            Enlaces y manuales
        </x-slot>

        <div class="grid gap-6 md:grid-cols-3">

            {{-- Wiki --}}
            <div class="rounded-xl border border-gray-200 dark:border-gray-800">

                <div class="border-b border-gray-200 dark:border-gray-800 p-4 font-semibold ">
                    Wiki
                </div>

                <div class="p-6">

                    @if ($this->record->wiki_url)
                        <a href="{{ $this->record->wiki_url }}" target="_blank"
                            class="text-primary-600 dark:text-primary-400 hover:underline">
                            Abrir Wiki →
                        </a>
                    @else
                        <div
                            class="
                        rounded-lg
                        border-2
                        border-dashed
                        border-gray-300 dark:border-gray-700
                        p-6
                        text-center
                        text-gray-500
                    ">
                            📖

                            <div class="mt-2">
                                Wiki no registrada
                            </div>

                        </div>
                    @endif

                </div>

            </div>
            <div class="rounded-xl border border-gray-200 dark:border-gray-800">

                <div class="border-b border-gray-200 dark:border-gray-800 p-4 font-semibold">
                    Manual Técnico
                </div>

                <div class="p-6">

                    @if ($this->record->manual_tecnico)
                        <a href="{{ route('archivos.ver', $this->record->manual_tecnico) }}" target="_blank"
                            class="text-primary-600 dark:text-primary-400 hover:underline">
                            Descargar →
                        </a>
                    @else
                        <div
                            class="
                        rounded-lg
                        border-2
                        border-dashed
                        border-gray-300 dark:border-gray-700
                        p-6
                        text-center
                        text-gray-500
                    ">
                            🛠️

                            <div class="mt-2">
                                Manual técnico no disponible
                            </div>

                        </div>
                    @endif

                </div>

            </div>
            <div class="rounded-xl border border-gray-200 dark:border-gray-800">

                <div class="border-b border-gray-200 dark:border-gray-800 p-4 font-semibold">
                    Manual Usuario
                </div>

                <div class="p-6">

                    @if ($this->record->manual_usuario)
                        <a href="{{ route('archivos.ver', $this->record->manual_usuario) }}" target="_blank"
                            class="text-primary-600 dark:text-primary-400 hover:underline">
                            Descargar →
                        </a>
                    @else
                        <div
                            class="
                        rounded-lg
                        border-2
                        border-dashed
                        border-gray-300 dark:border-gray-700
                        p-6
                        text-center
                        text-gray-500
                    ">
                            👤

                            <div class="mt-2">
                                Manual de usuario no disponible
                            </div>

                        </div>
                    @endif

                </div>

            </div>
        </div>

    </x-filament::section>

@endif
