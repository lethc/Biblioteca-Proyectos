@php
    $proyecto = $this->record;
    $tecnologias = $proyecto->tecnologias->unique('id')->sortBy('nombre');
    $hayMultimedia = $proyecto->imagenes->isNotEmpty() || $proyecto->video_url || $proyecto->video_local;
    $hayContenido = $proyecto->tiene_objetivo || $hayMultimedia;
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

<div class="grid items-start gap-6 lg:grid-cols-3">

    @if ($hayContenido)
        <div class="min-w-0 space-y-6 lg:col-span-2">

            @if ($proyecto->tiene_objetivo)
                <x-filament::section heading="Objetivo">
                    <div class="prose max-w-none dark:prose-invert prose-a:text-primary-600 dark:prose-a:text-primary-400">
                        {!! str($proyecto->objetivo)->sanitizeHtml() !!}
                    </div>
                </x-filament::section>
            @endif

            @if ($hayMultimedia)
                @include('filament.resources.proyectos.partials.galeria')
            @endif

        </div>
    @endif

    <x-filament::section heading="Información" @class(['min-w-0', 'lg:col-span-3' => ! $hayContenido])>
        <dl @class(['grid gap-4 text-sm', 'sm:grid-cols-2 lg:grid-cols-3' => ! $hayContenido])>

            @if ($proyecto->isGrupal())
                <x-ficha.dato nombre="Equipo">
                    <ul class="space-y-2">
                        @foreach ($proyecto->miembros->sortBy('name')->prepend($proyecto->usuario)->filter() as $persona)
                            <li class="flex items-center gap-2">
                                <x-foto-persona :user="$persona" class="size-7 text-[0.625rem]" />
                                <span class="min-w-0">
                                    {{ $persona->name }}
                                    @if ($loop->first)
                                        <span class="font-normal text-gray-500 dark:text-gray-400">(responsable)</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-ficha.dato>
            @else
                <x-ficha.dato nombre="Responsable">{{ $proyecto->usuario?->name }}</x-ficha.dato>
            @endif

            <x-ficha.dato nombre="Categoría">{{ $proyecto->categoria?->nombre ?? 'Sin categoría' }}</x-ficha.dato>

            @if ($proyecto->fecha_inicio)
                <x-ficha.dato nombre="Inicio">{{ $proyecto->fecha_inicio->format('d/m/Y') }}</x-ficha.dato>
            @endif

            @if ($proyecto->fecha_fin)
                <x-ficha.dato nombre="Entrega">{{ $proyecto->fecha_fin->format('d/m/Y') }}</x-ficha.dato>
            @endif

            @if ($tecnologias->isNotEmpty())
                <x-ficha.dato nombre="Tecnologías">
                    <div class="flex flex-wrap gap-2">
                        @foreach ($tecnologias as $tecnologia)
                            <x-tecnologia-mini-badge :tecnologia="$tecnologia" />
                        @endforeach
                    </div>
                </x-ficha.dato>
            @endif

            @if ($proyecto->repositorio_url)
                <x-ficha.dato nombre="Código">
                    <x-ficha.enlace :href="$proyecto->repositorio_url">Repositorio principal</x-ficha.enlace>
                </x-ficha.dato>
            @endif

        </dl>
    </x-filament::section>

</div>
