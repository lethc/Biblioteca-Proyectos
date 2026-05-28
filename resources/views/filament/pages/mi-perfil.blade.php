<x-filament-panels::page>

    <form wire:submit="save">

        {{ $this->form }}

        <div>

            <x-filament::button type="submit">

                Guardar perfil

            </x-filament::button>

        </div>

    </form>

</x-filament-panels::page>
