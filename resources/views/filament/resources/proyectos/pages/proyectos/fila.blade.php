@php
    $conAvance = $tareas['total'] && $clave !== 'cerrados';
@endphp

<li class="fila-proyecto" wire:key="fila-{{ $proyecto->id }}">
    @include('filament.resources.proyectos.pages.proyectos.portada')

    <div>
        <h3><a href="{{ $url }}">{{ $proyecto->nombre }}</a></h3>
        @if ($proyecto->tiene_descripcion)
            <p class="suave descripcion">{{ $proyecto->descripcion }}</p>
        @endif
    </div>

    @include('filament.resources.proyectos.pages.proyectos.categoria')

    <div>
        <p @class(['mal' => $va['color'] === 'danger', 'regular' => $va['color'] === 'warning'])>{{ $va['texto'] }}</p>
        <p class="suave">{{ $va['entrega'] }}</p>
    </div>

    <div @class(['vacio' => ! $conAvance])>
        @if ($conAvance)
            <p class="tabular-nums"><span class="sr-only">Avance: </span>{{ $tareas['avance'] }} %</p>
            <x-ficha.avance :valor="$tareas['avance']" class="mt-1 h-1.5!" />
        @endif
    </div>

    <div><x-fotos-equipo :proyecto="$proyecto" :con-nombre="false" /></div>
</li>
