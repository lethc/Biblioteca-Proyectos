@props(['titulo', 'abierta'])

{{-- La lista y la ficha de lo elegido. En el móvil se ve una cada vez: al cambiar, se empieza por arriba. --}}
<div {{ $attributes->class(['companeros con-indice', 'abierta' => $abierta]) }}
    x-data x-init="$wire.$watch('elegido', () => window.matchMedia('(width < 64rem)').matches && window.scrollTo(0, 0))">
    <nav class="indice" aria-label="{{ $titulo }}">
        {{ $indice }}
    </nav>

    <div class="ficha">
        <x-filament::link tag="button" size="sm" icon="heroicon-m-chevron-left" class="volver" wire:click="$set('elegido', null)">Ver todos</x-filament::link>
        {{ $slot }}
    </div>
</div>
