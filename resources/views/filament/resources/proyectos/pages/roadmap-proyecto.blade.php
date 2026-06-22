<x-filament-panels::page>

    <div class="space-y-6">

        <x-filament::section>

            <x-slot name="heading">
                {{ $this->record->nombre }}
            </x-slot>

            <div class="text-sm text-gray-500">
                Roadmap del proyecto
            </div>

        </x-filament::section>

        <x-filament::section>

            <x-slot name="heading">
                Tareas
            </x-slot>

            {{ $this->table }}

        </x-filament::section>

    </div>

</x-filament-panels::page>
