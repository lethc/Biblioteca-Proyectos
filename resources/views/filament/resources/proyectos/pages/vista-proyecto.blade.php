<x-filament-panels::page>

    @include('filament.resources.proyectos.partials.header')

    {{-- En el móvil no caben todas: la abierta tiene que quedar a la vista. --}}
    <x-filament::tabs label="Apartados del proyecto" class="pestanas-ficha"
        x-init="$nextTick(() => {
            const abierta = $el.querySelector('.fi-active')
            $el.scrollLeft = abierta.offsetLeft - $el.offsetLeft - ($el.clientWidth - abierta.offsetWidth) / 2
        })">
        @foreach ($pestanas as $clave => [$nombre, $icono])
            <x-filament::tabs.item :active="$pestana === $clave" :icon="$icono" wire:click="$set('tab', '{{ $clave }}')">
                {{ $nombre }}
            </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    <div class="space-y-6" wire:key="pestana-{{ $pestana }}">
        @include("filament.resources.proyectos.tabs.{$pestana}")
    </div>

</x-filament-panels::page>
