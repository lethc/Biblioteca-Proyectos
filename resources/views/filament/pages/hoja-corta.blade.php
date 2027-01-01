{{-- Crear o editar algo con pocos datos: las etiquetas a un lado y los botones al final. --}}
<x-filament-panels::page>
    <form id="form" wire:submit="{{ $guardar }}" class="hoja-de-proyecto crear-proyecto">
        {{ $this->form }}

        <div class="pie">
            <p class="suave">{{ $nota }}</p>
            <x-filament::button tag="a" color="gray" :href="$volver">Cancelar</x-filament::button>
            @if ($guardar === 'create')
                <x-filament::button color="gray" wire:click="createAnother">Crear y añadir otro</x-filament::button>
            @endif
            <x-filament::button type="submit" form="form" :key-bindings="['mod+s']">{{ $boton }}</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
