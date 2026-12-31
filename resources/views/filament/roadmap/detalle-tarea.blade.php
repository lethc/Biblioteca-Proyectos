@use('Filament\Support\Icons\Heroicon')
<div class="space-y-6">

    <div>

        <h2 class="text-2xl font-bold">
            {{ $tarea->titulo }}
        </h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">

            Tarea de la hoja de ruta del proyecto

        </p>

    </div>

    <x-filament::section>

        <div class="space-y-6">

            <div>

                <div class="flex items-center gap-3">

                    <x-filament::badge :color="$tarea->estado->getColor()" :icon="$tarea->estado->getIcon()">
                        {{ $tarea->estado->getLabel() }}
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

                <div class="flex items-start gap-2 text-sm">

                    <x-filament::icon :icon="Heroicon::OutlinedCalendarDays" class="h-5 w-5 shrink-0 text-gray-500" />

                    <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                        <dt class="text-gray-500 dark:text-gray-400">Previsto</dt>
                        <dd class="font-medium">
                            {{ $tarea->fecha_inicio?->format('d/m/Y') ?? '—' }} al {{ $tarea->fecha_fin?->format('d/m/Y') ?? '—' }}
                        </dd>
                        <dt class="text-gray-500 dark:text-gray-400">Real</dt>
                        <dd class="font-medium">
                            {{ $tarea->inicio_real?->format('d/m/Y') ?? '—' }} al {{ $tarea->fin_real?->format('d/m/Y') ?? '—' }}
                        </dd>
                    </dl>

                </div>

            </div>

        </div>

    </x-filament::section>


<x-filament::section>

    <x-slot name="heading">

        <div class="flex items-center justify-between w-full">

            <span>Checklist</span>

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

        <ul class="space-y-2 text-sm">
            @forelse ($tarea->cambiosEstado()->with('usuario')->get()->reverse() as $cambio)
                <li class="flex flex-wrap items-center gap-2">
                    <x-filament::badge :color="$cambio->estado->getColor()" :icon="$cambio->estado->getIcon()">
                        {{ $cambio->estado->getLabel() }}
                    </x-filament::badge>
                    <span class="text-gray-500 dark:text-gray-400">
                        {{ $cambio->fecha->format('d/m/Y') }}{{ $cambio->usuario ? ' · '.$cambio->usuario->name : '' }}
                    </span>
                </li>
            @empty
                <li class="text-gray-500 dark:text-gray-400">Sin cambios de estado registrados.</li>
            @endforelse
        </ul>

    </x-filament::section>

    <x-filament::section>

        <x-slot name="heading">

            Descripción

        </x-slot>

        @if (filled($tarea->descripcion))
            <div class="prose dark:prose-invert max-w-none">

                {!! str($tarea->descripcion)->sanitizeHtml() !!}

            </div>
        @else
            <div class="text-sm text-gray-500">

                Esta tarea todavía no tiene descripción.

            </div>
        @endif

    </x-filament::section>

</div>
