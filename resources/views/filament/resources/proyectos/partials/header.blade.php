{{-- HEADER --}}

<x-filament::section>

    <div class="flex items-start justify-between gap-6">

        <div class="space-y-3">

            @if ($this->record->descripcion)
                <div class="text-sm text-gray-500">
                    {{ $this->record->descripcion }}
                </div>
            @else
                <div
                    class="
                    text-sm
                    text-gray-500
                    italic
                ">
                    Este proyecto todavía no tiene una descripción registrada.
                </div>
            @endif

        </div>

        <div class="flex flex-wrap gap-3 pt-2">

            <x-filament::badge color="primary">
                👤 {{ $this->record->usuario?->name }}
            </x-filament::badge>

            @if ($this->record->categoria)
                <x-filament::badge :color="\Filament\Support\Colors\Color::hex($this->record->categoria->color)" icon="heroicon-m-tag">
                    {{ $this->record->categoria->nombre }}
                </x-filament::badge>
            @endif

            <x-filament::badge :color="$this->record->estado?->getColor() ?? 'gray'" :icon="$this->record->estado?->getIcon()">
                {{ $this->record->estado?->getLabel() ?? 'Sin estado' }}
            </x-filament::badge>

            @if ($this->record->tipo === 'grupal')
                <x-filament::badge color="success">
                    👥 {{ $this->record->miembros->count() + 1 }}
                </x-filament::badge>
            @else
                <x-filament::badge color="success">
                    👤 Individual
                </x-filament::badge>
            @endif

            {{--
            <x-filament::badge color="info">
                📋 {{ $this->record->roadmapItems->count() }}
            </x-filament::badge>
            --}}

        </div>

    </div>

</x-filament::section>
