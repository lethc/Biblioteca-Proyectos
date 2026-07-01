@use('Filament\Support\Icons\Heroicon')
<div class="space-y-6">

    <div>

        <h2 class="text-2xl font-bold">
            {{ $tarea->titulo }}
        </h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">

            Tarea del roadmap del proyecto

        </p>

    </div>

    <x-filament::section>

        <div class="space-y-6">

            <div>

                <div class="flex items-center gap-3">

                    <x-filament::badge :color="match ($tarea->estado) {
                        'pendiente' => 'gray',

                        'en_progreso' => 'warning',

                        'completado' => 'success',

                        default => 'gray',
                    }">

                        {{ ucfirst(str_replace('_', ' ', $tarea->estado)) }}

                    </x-filament::badge>

                    <x-filament::badge :color="match ($tarea->prioridad) {
                        'alta' => 'danger',

                        'media' => 'warning',

                        'baja' => 'success',

                        default => 'gray',
                    }">

                        {{ ucfirst($tarea->prioridad) }}

                    </x-filament::badge>

                </div>

            </div>

            <div>

                <div class="mb-2 flex justify-between text-sm">

                    <span class="text-gray-500">

                        Progreso

                        {{ $tarea->progreso }}%

                    </span>

                </div>

                <div class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">

                    <div class="h-full bg-primary-500" style="width:{{ $tarea->progreso }}%"></div>

                </div>

            </div>

            <div class="grid grid-cols-2 gap-5">

                <div>

                    <div class="flex items-center gap-2 text-sm">

                        <x-filament::icon :icon="Heroicon::OutlinedUser" class="h-5 w-5 text-primary-500" />

                        <span class="font-medium">
                            {{ $tarea->responsable?->name ?? 'Sin asignar' }}
                        </span>

                    </div>

                </div>

                <div>

                    <div class="flex items-center gap-2 text-sm">

                        <x-filament::icon :icon="Heroicon::OutlinedCalendarDays" class="h-5 w-5 text-gray-500" />

                        <span class="font-medium">
                            {{ $tarea->fecha_fin?->format('d/m/Y') ?? '—' }}
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </x-filament::section>


<x-filament::section>

    <x-slot name="heading">

        <div class="flex items-center justify-between w-full">

            <span>Checklist</span>

            <button
                class="text-sm text-primary-600 hover:text-primary-500">
                + Nueva subtarea
            </button>

        </div>

    </x-slot>

    {{-- Temporalmente quitamos el checklist --}}

<livewire:checklist-manager
    :roadmap-item="$tarea"
/>

</x-filament::section>

    <x-filament::section>

        <x-slot name="heading">

            Actividad

        </x-slot>

        <div class="text-sm text-gray-500">

            Próximamente.

        </div>

    </x-filament::section>

    <x-filament::section>

        <x-slot name="heading">

            Descripción

        </x-slot>

        @if (filled($tarea->descripcion))
            <div class="prose dark:prose-invert max-w-none">

                {!! $tarea->descripcion !!}

            </div>
        @else
            <div class="text-sm text-gray-500">

                Esta tarea todavía no tiene descripción.

            </div>
        @endif

    </x-filament::section>

</div>
