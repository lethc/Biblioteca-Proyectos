@php
    $tecnologias = $proyecto->tecnologias->pluck('nombre')->unique();
@endphp

<li class="tarjeta-proyecto" wire:key="tarjeta-{{ $proyecto->id }}">
    @include('filament.resources.proyectos.pages.proyectos.portada')

    <div class="cuerpo">
        <h3><a href="{{ $url }}">{{ $proyecto->nombre }}</a></h3>

        @if ($proyecto->tiene_descripcion)
            <p class="suave descripcion">{{ $proyecto->descripcion }}</p>
        @endif

        @include('filament.resources.proyectos.pages.proyectos.categoria')

        @if ($tecnologias->isNotEmpty())
            <p class="suave">{{ $tecnologias->take(4)->join(', ') }}{{ $tecnologias->count() > 4 ? ' y '.($tecnologias->count() - 4).' más' : '' }}</p>
        @endif

        <div class="abajo">
            @if ($tareas['total'] && $clave !== 'cerrados')
                <div class="avance">
                    <x-ficha.avance :valor="$tareas['avance']" class="h-1.5!" />
                    <span class="suave tabular-nums"><span class="sr-only">Avance: </span>{{ $tareas['avance'] }} %</span>
                </div>
            @endif

            <p class="va">
                <span @class(['mal' => $va['color'] === 'danger', 'regular' => $va['color'] === 'warning'])>{{ $va['texto'] }}</span>
                <span class="suave">{{ $va['entrega'] }}</span>
            </p>

            <x-fotos-equipo :proyecto="$proyecto" class="suave" />
        </div>
    </div>
</li>
