<x-filament-panels::page>

    @include('filament.resources.proyectos.partials.header')

    <x-filament::tabs label="Apartados del proyecto" class="w-full sm:w-auto sm:self-start">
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
