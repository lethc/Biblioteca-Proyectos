@php($proyecto = $this->record)

<x-filament::section>
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between lg:gap-6">

        @if ($proyecto->tiene_descripcion)
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $proyecto->descripcion }}</p>
        @endif

        <div class="flex shrink-0 flex-wrap items-center gap-2">
            <x-filament::badge :color="$proyecto->estado?->getColor() ?? 'gray'" :icon="$proyecto->estado?->getIcon()">
                {{ $proyecto->estado?->getLabel() ?? 'Sin estado' }}
            </x-filament::badge>

            @if ($proyecto->categoria)
                <x-filament::badge :color="\Filament\Support\Colors\Color::hex($proyecto->categoria->color)" icon="heroicon-m-tag">
                    {{ $proyecto->categoria->nombre }}
                </x-filament::badge>
            @endif

            <x-fotos-equipo :proyecto="$proyecto" class="text-sm" />
        </div>

    </div>
</x-filament::section>
