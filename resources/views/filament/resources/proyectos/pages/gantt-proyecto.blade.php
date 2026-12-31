<x-filament-panels::page>

    @if ($this->tareas)
        <div class="fi-gantt-panel space-y-4">

            <div id="gantt" wire:ignore data-tareas="{{ json_encode($this->tareas) }}"></div>

            <div class="flex flex-wrap items-center gap-2">
                @foreach (\App\Enums\Estado::cases() as $estado)
                    <x-filament::badge :color="$estado->getColor()" :icon="$estado->getIcon()">
                        {{ $estado->getLabel() }}
                    </x-filament::badge>
                @endforeach
            </div>

        </div>

        @vite('resources/js/gantt.js')
    @else
        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Ninguna tarea tiene fechas todavía. Ponlas en la hoja de ruta para verlas aquí.
            </p>
        </x-filament::section>
    @endif

    @if ($this->sinFechas)
        <x-filament::section heading="Tareas sin fechas" description="No aparecen en el Gantt hasta que tengan un inicio o una entrega.">
            <ul class="list-disc space-y-1 ps-5 text-sm">
                @foreach ($this->sinFechas as $titulo)
                    <li>{{ $titulo }}</li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

</x-filament-panels::page>
