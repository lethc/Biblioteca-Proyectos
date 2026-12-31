@php
    $actual = $this->paginaActual();
    $version = $this->versionActual();
    $paginas = $this->record->paginas()->get();
@endphp

<x-filament-panels::page>

    <div class="grid items-start gap-6 lg:grid-cols-[16rem_minmax(0,1fr)]">

        <nav aria-label="Páginas de la documentación" class="lg:sticky lg:top-24">
            <x-filament::section compact>
                <ul class="space-y-1">
                    @if (! $paginas->contains('es_readme', true))
                        <li>
                            <a href="{{ $this->urlDe() }}" @if (! $actual) aria-current="page" @endif
                                @class([
                                    'block rounded-lg px-3 py-2 text-sm text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-white/5',
                                    'bg-gray-100 dark:bg-white/5' => ! $actual,
                                ])>
                                README (sin escribir)
                            </a>
                        </li>
                    @endif

                    @foreach ($paginas as $pagina)
                        @php($abierta = $pagina->is($actual))
                        <li>
                            <a href="{{ $this->urlDe($pagina) }}" @if ($abierta) aria-current="page" @endif
                                @class([
                                    'block break-words rounded-lg px-3 py-2 text-sm hover:bg-gray-100 dark:hover:bg-white/5',
                                    'bg-gray-100 font-semibold text-primary-600 dark:bg-white/5 dark:text-primary-400' => $abierta,
                                ])>
                                {{ $pagina->titulo }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        </nav>

        <x-filament::section>

            @if ($actual)
                <div class="mb-6 flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-4 dark:border-white/10">
                    <div class="min-w-0">
                        <h2 class="break-words text-xl font-semibold">{{ $version->titulo ?? $actual->titulo }}</h2>
                        @if ($guardada = $version ?? $actual->ultimaVersion)
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ $version ? 'Versión del' : 'Actualizada el' }}
                                {{ $guardada->momento() }}{{ $guardada->usuario ? ' por '.$guardada->usuario->name : '' }}
                            </p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        @if ($version)
                            <x-filament::button tag="a" :href="$this->urlDe($actual)" color="gray">
                                Volver a la actual
                            </x-filament::button>
                            @if ($this->restaurarAction->isVisible())
                                {{ $this->restaurarAction }}
                            @endif
                        @else
                            @foreach ([$this->subirAction, $this->bajarAction, $this->historialAction, $this->eliminarAction, $this->editarAction] as $accion)
                                @if ($accion->isVisible())
                                    {{ $accion }}
                                @endif
                            @endforeach
                        @endif
                    </div>
                </div>

                @php($contenido = $version ? $version->contenido : $actual->contenido)

                @if (filled($contenido))
                    <div class="fi-prose documento max-w-none">
                        {{ \App\Support\Markdown::render($contenido) }}
                    </div>
                @else
                    <p class="text-gray-500 dark:text-gray-400">Esta página está vacía.</p>
                @endif
            @else
                <div class="flex flex-col items-center gap-4 py-12 text-center">
                    <h2 class="text-lg font-semibold">Este proyecto todavía no tiene README</h2>
                    <p class="max-w-md text-sm text-gray-500 dark:text-gray-400">
                        Es lo primero que se lee: qué hace el proyecto, con qué tecnologías y cómo se ejecuta.
                    </p>
                    @if ($this->puedeEditar())
                        {{ $this->editarAction }}
                    @endif
                </div>
            @endif

        </x-filament::section>

    </div>

</x-filament-panels::page>
