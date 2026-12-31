@php
    $resumen = $this->record->resumenTareas();
    $completadas = $resumen['estados']['completado'];
@endphp

<x-filament::section heading="Avance del proyecto">

    @if (array_sum($resumen['estados']) === 0)
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Este proyecto todavía no tiene tareas.
        </p>
    @else
        <div class="mb-2 flex justify-between text-sm">
            <span class="text-gray-500 dark:text-gray-400">
                {{ $completadas }} de {{ $resumen['total'] }} tareas completadas
            </span>
            <span class="font-semibold">{{ $resumen['avance'] }}%</span>
        </div>

        <div class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800" role="progressbar"
            aria-label="Avance del proyecto" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $resumen['avance'] }}">
            <div class="h-full bg-primary-500" style="width: {{ $resumen['avance'] }}%"></div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @if ($resumen['atrasadas'])
                <x-filament::badge color="danger" icon="heroicon-m-exclamation-triangle">
                    Atrasadas: {{ $resumen['atrasadas'] }}
                </x-filament::badge>
            @endif
            @foreach (\App\Enums\Estado::cases() as $estado)
                @continue(! $resumen['estados'][$estado->value])
                <x-filament::badge :color="$estado->getColor()" :icon="$estado->getIcon()">
                    {{ $estado->getLabel() }}: {{ $resumen['estados'][$estado->value] }}
                </x-filament::badge>
            @endforeach
        </div>
    @endif

</x-filament::section>
