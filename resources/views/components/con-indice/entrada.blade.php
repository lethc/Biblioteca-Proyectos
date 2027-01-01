@props(['clave', 'href', 'actual' => null])

{{-- Un enlace de verdad: se puede abrir en otra pestaña. --}}
<li wire:key="entrada-{{ $clave }}">
    <a href="{{ $href }}" wire:click.prevent="$set('elegido', '{{ $clave }}')" @if ((string) $clave === $actual) aria-current="true" @endif>{{ $slot }}</a>
</li>
