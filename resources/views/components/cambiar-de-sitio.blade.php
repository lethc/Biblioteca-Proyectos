@props(['id', 'actual' => null, 'opciones', 'vacio', 'etiqueta'])

{{-- Se guarda al elegir. La clave incluye dónde está para que la lista diga siempre lo guardado. --}}
<x-filament::input.wrapper {{ $attributes->class('cambiar-de-sitio') }} wire:key="sitio-{{ $id }}-{{ $actual ?? 'ninguno' }}">
    <x-filament::input.select aria-label="{{ $etiqueta }}" x-on:change="$wire.mover({{ $id }}, Number($event.target.value) || null)">
        <option value="" @selected($actual === null)>{{ $vacio }}</option>
        @foreach ($opciones as $valor => $nombre)
            <option value="{{ $valor }}" @selected($valor === $actual)>{{ $nombre }}</option>
        @endforeach
    </x-filament::input.select>
</x-filament::input.wrapper>
