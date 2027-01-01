@props(['campo', 'nombre', 'opciones', 'elegidas' => []])

{{-- Se pueden marcar varias: el botón dice la primera y cuántas más. --}}
@php
    $primera = $elegidas ? ($opciones->get(head($elegidas))['nombre'] ?? $nombre) : null;
    $texto = $primera ? $primera.(count($elegidas) > 1 ? ' y '.(count($elegidas) - 1).' más' : '') : $nombre;
@endphp

<x-filament::dropdown placement="bottom-start" max-height="20rem" {{ $attributes }}>
    <x-slot name="trigger">
        <x-filament::button :color="$primera ? 'primary' : 'gray'" :outlined="(bool) $primera" icon="heroicon-m-chevron-down" icon-position="after">
            @if ($primera)<span class="sr-only">{{ $nombre }}: </span>@endif{{ $texto }}
        </x-filament::button>
    </x-slot>

    <fieldset class="opciones-de-filtro">
        <legend class="sr-only">{{ $nombre }}</legend>
        @foreach ($opciones as $valor => $opcion)
            <label wire:key="{{ $campo }}-{{ $valor }}">
                <x-filament::input.checkbox wire:model.live="{{ $campo }}" value="{{ $valor }}" />
                @if ($opcion['color'])<x-muestra-de-color :color="$opcion['color']" />@endif
                {{ $opcion['nombre'] }}
            </label>
        @endforeach
    </fieldset>
</x-filament::dropdown>
