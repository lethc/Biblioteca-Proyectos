@php($proyecto = $this->record)

<div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-6">

    @if ($proyecto->tiene_descripcion)
        <p class="max-w-prose text-gray-600 dark:text-gray-300">{{ $proyecto->descripcion }}</p>
    @endif

    <div class="flex shrink-0 flex-wrap items-center gap-2">
        <x-filament::badge :color="$proyecto->estado->getColor()" :icon="$proyecto->estado->getIcon()">
            {{ $proyecto->estado->getLabel() }}
        </x-filament::badge>

        <x-filament::badge :color="$proyecto->categoria ? \Filament\Support\Colors\Color::hex($proyecto->categoria->color) : 'gray'" icon="heroicon-m-tag">
            {{ $proyecto->categoria?->nombre ?? 'Sin categoría' }}
        </x-filament::badge>
    </div>

</div>
