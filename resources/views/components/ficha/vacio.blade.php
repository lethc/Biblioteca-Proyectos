@props(['enlace' => null, 'accion' => null])

<x-filament::section>
    <div class="flex flex-col items-center gap-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
        <p>{{ $slot }}</p>

        @if ($enlace)
            <x-filament::button tag="a" :href="$enlace" size="sm">{{ $accion }}</x-filament::button>
        @endif
    </div>
</x-filament::section>
