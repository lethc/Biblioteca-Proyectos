@props(['enlace' => null, 'accion' => null, 'icono' => 'heroicon-o-document-text'])

<x-filament::empty-state :heading="new \Illuminate\Support\HtmlString(trim($slot))" :icon="$icono" icon-color="gray">
    @if ($enlace)
        <x-slot name="footer">
            <x-filament::button tag="a" :href="$enlace" size="sm">{{ $accion }}</x-filament::button>
        </x-slot>
    @endif
</x-filament::empty-state>
