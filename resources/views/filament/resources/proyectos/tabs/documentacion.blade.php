@php
    $proyecto = $this->record;
    $actual = $this->paginaActual();
    $version = $this->versionActual();
    $paginas = $proyecto->paginas()->get();
    $puedeEditar = $this->puedeEditarDocumentacion();
    $manuales = array_filter([
        'Manual técnico' => $proyecto->manual_tecnico ? route('archivos.ver', $proyecto->manual_tecnico) : null,
        'Manual de usuario' => $proyecto->manual_usuario ? route('archivos.ver', $proyecto->manual_usuario) : null,
        'Wiki' => $proyecto->wiki_url,
    ]);

    [$texto, $apartados] = \App\Support\Markdown::conIndice($this->textoDePagina());

    // Con una sola página no hay entre qué elegir: el texto va primero y el índice, a un lado.
    $soloReadme = ! $manuales && $paginas->every('es_readme');
    $hayIndice = ! $soloReadme || ($actual && ($apartados || $puedeEditar));
@endphp

<div @class([
    'grid items-start gap-x-12 gap-y-6',
    'lg:grid-cols-[14rem_minmax(0,1fr)]' => $hayIndice && ! $soloReadme,
    'lg:grid-cols-[minmax(0,1fr)_14rem]' => $hayIndice && $soloReadme,
])>

    @if ($hayIndice)
        <nav aria-label="Índice de la documentación" x-data="{ abierto: false }"
            @class(['indice-documentacion lg:sticky lg:top-24 lg:max-h-[calc(100dvh-7rem)] lg:overflow-y-auto', 'lg:order-last' => $soloReadme])>

            {{-- En el móvil, el índice empieza plegado para que el texto quede arriba. --}}
            <x-filament::button color="gray" icon="heroicon-m-chevron-down" icon-position="after"
                class="w-full justify-between lg:hidden" aria-controls="contenido-indice"
                x-on:click="abierto = ! abierto" x-bind:aria-expanded="abierto">
                Índice
            </x-filament::button>

            <div id="contenido-indice" class="space-y-6 max-lg:mt-4 max-lg:hidden" x-bind:class="{ 'max-lg:hidden': ! abierto }">
                <div>
                    <h2 class="rotulo">{{ $soloReadme ? 'En esta página' : 'Páginas' }}</h2>

                    @if ($soloReadme)
                        @include('filament.resources.proyectos.partials.apartados-pagina')
                    @else
                        <ul class="space-y-0.5">
                            @if (! $paginas->contains('es_readme', true))
                                <li>
                                    <x-ficha.pagina :href="$this->urlDe()" :abierta="! $actual">README (sin escribir)</x-ficha.pagina>
                                </li>
                            @endif

                            @foreach ($paginas as $pagina)
                                <li>
                                    <x-ficha.pagina :href="$this->urlDe($pagina)" :$pagina :abierta="$pagina->is($actual)">{{ $pagina->titulo }}</x-ficha.pagina>

                                    @if ($apartados && $pagina->is($actual))
                                        <div class="my-1 ms-5">
                                            @include('filament.resources.proyectos.partials.apartados-pagina')
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($puedeEditar)
                        <div class="mt-3 flex flex-col items-start gap-2 px-3">
                            {{ $this->nuevaPaginaAction }}
                            @if ($this->recuperarAction->isVisible())
                                {{ $this->recuperarAction }}
                            @endif
                        </div>
                    @endif
                </div>

                @if ($manuales)
                    <div>
                        <h2 class="rotulo">Manuales y enlaces</h2>
                        <ul class="space-y-0.5">
                            @foreach ($manuales as $nombre => $enlace)
                                <li>
                                    <a href="{{ $enlace }}" target="_blank" rel="noopener" class="pagina">
                                        {{ $nombre }}
                                        <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="size-4 text-gray-400 dark:text-gray-500" />
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </nav>
    @endif

    <article id="texto-documentacion" class="min-w-0 scroll-mt-24" wire:key="pagina-{{ $actual?->id }}-{{ $version?->id }}">
        @if ($actual)
            <header class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-white/10">
                <div class="min-w-0">
                    <h2 class="break-words text-xl font-semibold">{{ $version->titulo ?? $actual->titulo }}</h2>
                    @if ($guardada = $version ?? $actual->ultimaVersion)
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400" title="{{ $guardada->momento() }}">
                            {{ $version ? 'Versión del '.$guardada->momento() : 'Actualizada el '.\App\Support\Fecha::larga($guardada->fechaLocal()) }}{{ $guardada->usuario ? ' por '.$guardada->usuario->name : '' }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($version)
                        <x-filament::button color="gray" wire:click="abrirPagina({{ $actual->es_readme ? 'null' : $actual->id }})">
                            Volver a la actual
                        </x-filament::button>
                        @if ($puedeEditar)
                            {{ $this->restaurarAction }}
                        @endif
                    @else
                        @if ($puedeEditar && ! $actual->es_readme)
                            <x-filament-actions::group label="Mover o eliminar la página" color="gray"
                                :actions="[$this->subirAction, $this->bajarAction, $this->eliminarAction]" />
                        @endif
                        {{ $this->historialAction }}
                        @if ($puedeEditar)
                            {{ $this->editarPaginaAction }}
                        @endif
                    @endif
                </div>
            </header>

            @if (filled((string) $texto))
                <div class="fi-prose documento">{{ $texto }}</div>
            @else
                <p class="text-gray-500 dark:text-gray-400">Esta página está vacía.</p>
            @endif
        @else
            <x-filament::empty-state icon="heroicon-o-document-text" icon-color="gray"
                heading="Este proyecto todavía no tiene README"
                description="Es lo primero que se lee: qué hace el proyecto, con qué tecnologías y cómo se ejecuta.">
                @if ($puedeEditar)
                    <x-slot name="footer">
                        <div class="flex flex-wrap items-center justify-center gap-4">
                            {{ $this->editarPaginaAction }}
                            @if (! $hayIndice)
                                {{ $this->nuevaPaginaAction }}
                                @if ($this->recuperarAction->isVisible())
                                    {{ $this->recuperarAction }}
                                @endif
                            @endif
                        </div>
                    </x-slot>
                @endif
            </x-filament::empty-state>
        @endif
    </article>

</div>
