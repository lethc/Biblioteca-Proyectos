@php
    $proyecto = $this->record;
    $documentacion = \App\Filament\Resources\Proyectos\ProyectoResource::getUrl('documentacion', ['record' => $proyecto]);
    $readme = $proyecto->readme;
    $paginas = $proyecto->paginas()->where('es_readme', false)->get();
    $enlaces = array_filter([
        'Wiki' => $proyecto->wiki_url,
        'Manual técnico' => $proyecto->manual_tecnico ? route('archivos.ver', $proyecto->manual_tecnico) : null,
        'Manual de usuario' => $proyecto->manual_usuario ? route('archivos.ver', $proyecto->manual_usuario) : null,
    ]);
@endphp

@if (filled($readme?->contenido) || $paginas->isNotEmpty())
    <x-filament::section heading="README">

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
@else
    <x-ficha.vacio :enlace="$editar ? $documentacion : null" accion="Escribir el README">
        Este proyecto todavía no tiene README.
    </x-ficha.vacio>
@endif

@if ($enlaces)
    <x-filament::section heading="Enlaces y manuales">
        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($enlaces as $nombre => $enlace)
                <x-ficha.enlace :href="$enlace">{{ $nombre }}</x-ficha.enlace>
            @endforeach
        </div>
    </x-filament::section>
@endif
