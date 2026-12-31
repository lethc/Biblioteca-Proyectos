@php
    $proyecto = $this->record;
    $tecnologias = $proyecto->tecnologias->unique('id')->sortBy('nombre');
    $tareas = $proyecto->roadmapItems()->porUrgencia()->with('responsable')->get();
    $proyecto->setRelation('roadmapItems', $tareas);
    $abiertas = $tareas->whereIn('estado', \App\Enums\Estado::abiertos())->values();
    $hayMultimedia = $proyecto->imagenes->isNotEmpty() || $proyecto->video_url || $proyecto->video_local;
    $hayContenido = $proyecto->tiene_objetivo || $tareas->isNotEmpty() || $hayMultimedia;
    $enlaces = array_filter([
        'Código' => $proyecto->repositorio_url,
        'Aplicación' => $proyecto->deploy_produccion,
        'Versión de pruebas' => $proyecto->deploy_qa,
    ]);
@endphp

@if ($pendiente)
    <x-filament::section heading="Completa la ficha" description="Solo lo ve quien puede editar el proyecto." icon="heroicon-o-clipboard-document-check">
        <div class="flex flex-wrap gap-2">
            @foreach ($pendiente as $nombre => $enlace)
                <x-filament::button tag="a" :href="$enlace" color="gray" size="sm" icon="heroicon-m-plus">
                    {{ $nombre }}
                </x-filament::button>
            @endforeach
        </div>
    </x-filament::section>
@endif

@include('filament.resources.proyectos.partials.cifras')

<div class="grid items-start gap-x-8 gap-y-6 lg:grid-cols-3">

    @if ($hayContenido)
        <div class="min-w-0 space-y-8 lg:col-span-2">

            @if ($proyecto->tiene_objetivo)
                <x-ficha.apartado titulo="Objetivo">
                    <div class="objetivo prose prose-sm max-w-prose dark:prose-invert prose-a:text-primary-600 dark:prose-a:text-primary-400">
                        {!! str($proyecto->objetivo)->sanitizeHtml() !!}
                    </div>
                </x-ficha.apartado>
            @endif

            @if ($tareas->isNotEmpty())
                @include('filament.resources.proyectos.partials.tareas-abiertas', ['total' => $tareas->count()])
            @endif

            @if ($hayMultimedia)
                @include('filament.resources.proyectos.partials.galeria')
            @endif

        </div>
    @endif

    <x-filament::section @class(['min-w-0', 'lg:col-span-3' => ! $hayContenido]) aria-label="Datos del proyecto">
        <dl @class(['datos-ficha text-sm', 'en-columnas' => ! $hayContenido])>

            <x-ficha.dato :nombre="$proyecto->isGrupal() ? 'Equipo' : 'Responsable'">
                <ul class="mt-2 space-y-2">
                    @foreach ($proyecto->miembros->sortBy('name')->prepend($proyecto->usuario)->filter()->unique('id') as $persona)
                        <li class="flex items-center gap-2">
                            <x-foto-persona :user="$persona" class="size-7 text-[0.625rem]" />
                            <span class="min-w-0">
                                {{ $persona->name }}
                                @if ($loop->first && $proyecto->isGrupal())
                                    <span class="font-normal text-gray-500 dark:text-gray-400">(responsable)</span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            </x-ficha.dato>

            @if ($proyecto->fecha_inicio && $proyecto->fecha_fin)
                <x-ficha.dato nombre="Fechas">Del {{ $proyecto->fecha_inicio->format('d/m/Y') }} al {{ $proyecto->fecha_fin->format('d/m/Y') }}</x-ficha.dato>
            @elseif ($proyecto->fecha_inicio)
                <x-ficha.dato nombre="Inicio">{{ $proyecto->fecha_inicio->format('d/m/Y') }}</x-ficha.dato>
            @endif

            @if ($tecnologias->isNotEmpty())
                <x-ficha.dato nombre="Tecnologías">
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($tecnologias as $tecnologia)
                            <x-tecnologia-mini-badge :tecnologia="$tecnologia" />
                        @endforeach
                    </div>
                </x-ficha.dato>
            @endif

            @if ($enlaces)
                <x-ficha.dato nombre="Enlaces">
                    <div class="mt-2 flex flex-col items-start gap-2">
                        @foreach ($enlaces as $nombre => $enlace)
                            <x-filament::link :href="$enlace" target="_blank" rel="noopener" icon="heroicon-m-arrow-top-right-on-square" icon-position="after">
                                {{ $nombre }}
                            </x-filament::link>
                        @endforeach
                    </div>
                </x-ficha.dato>
            @endif

        </dl>
    </x-filament::section>

</div>
