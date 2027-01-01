@php
    $esPersona = $tarjeta instanceof \App\Models\User;
    $nombre = $esPersona ? $tarjeta->name : $tarjeta->nombre;
    $persona = $esPersona ? $tarjeta : $tarjeta->usuario;
@endphp

<li wire:key="tarjeta-{{ $tarjeta->id }}" data-tarjeta="{{ $tarjeta->id }}" data-nombre="{{ $nombre }}" data-url="{{ $url($tarjeta) }}" data-buscar="{{ $hayQueBuscar($tarjeta) }}"
    draggable="true" x-on:dragstart="coger($event, {{ $tarjeta->id }})" x-show="$el.dataset.buscar.includes(termino)"
    x-bind:class="{ 'en-camino': arrastradas.includes({{ $tarjeta->id }}) || moviendo.includes({{ $tarjeta->id }}) }">
    <label>
        <input type="checkbox" class="sr-only" value="{{ $tarjeta->id }}" x-model.number="elegidas">
        @if ($persona)
            <x-foto-persona :user="$persona" @class(['size-6 text-[.625rem]', 'order-last' => ! $esPersona]) />
        @endif
        <span>
            {{ $nombre }}
            @if ($esPersona && ! $tarjeta->estaAprobado())
                <span class="suave">Sin acceso</span>
            @endif
        </span>
    </label>
</li>
