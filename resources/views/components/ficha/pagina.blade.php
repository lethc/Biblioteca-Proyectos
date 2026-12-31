@props(['href', 'pagina' => null, 'abierta' => false])

{{-- Es un enlace de verdad, para poder abrirlo en otra pestaña del navegador. --}}
<a href="{{ $href }}" @if ($abierta) aria-current="page" @endif
    x-on:click="
        if ($event.ctrlKey || $event.metaKey || $event.shiftKey) return
        $event.preventDefault()
        abierto = false
        $wire.abrirPagina({{ $pagina?->es_readme === false ? $pagina->id : 'null' }})
    "
    {{ $attributes->class('pagina') }}>
    {{ $slot }}
</a>
