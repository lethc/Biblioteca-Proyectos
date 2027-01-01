@php
    $subtareas = $tarea->checklistItems()->count();
    $aviso = $tarea->avisoEntrega();
@endphp

<div class="space-y-6">

    <x-filament::section>
        <div class="space-y-5">

            <div class="flex flex-wrap items-center gap-2">
                <x-filament::badge :color="$tarea->estado->getColor()" :icon="$tarea->estado->getIcon()">
                    {{ $tarea->estado->getLabel() }}
                </x-filament::badge>

                <x-filament::badge :color="match ($tarea->prioridad) {
                    'alta' => 'danger',
                    'media' => 'warning',
                    'baja' => 'success',
                    default => 'gray',
                }">
                    Prioridad {{ $tarea->prioridad }}
                </x-filament::badge>

                @if ($aviso)
                    <x-filament::badge :color="$tarea->estaAtrasada() ? 'danger' : 'warning'" icon="heroicon-m-clock">
                        {{ $tarea->estaAtrasada() ? $aviso : 'Se entrega '.($aviso === 'Es hoy' ? 'hoy' : 'mañana') }}
                    </x-filament::badge>
                @endif
            </div>

            <div>
                <div class="mb-2 flex justify-between text-sm">
                    <span class="text-gray-500 dark:text-gray-400">
                        Progreso{{ $subtareas ? ', según las subtareas' : '' }}
                    </span>
                    <span class="font-semibold">{{ $tarea->progreso }}%</span>
                </div>
                <div class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800" role="progressbar"
                    aria-label="Progreso de la tarea" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $tarea->progreso }}">
                    <div class="h-full bg-primary-500" style="width: {{ $tarea->progreso }}%"></div>
                </div>
            </div>

            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                <dt class="text-gray-500 dark:text-gray-400">Responsable</dt>
                <dd class="font-medium">{{ $tarea->responsable?->name ?? 'Sin asignar' }}</dd>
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
    </x-filament::section>

    <x-filament::section heading="Descripción">
        {{-- El editor guarda «<p></p>» cuando no se escribe nada. --}}
        @if (filled(trim(strip_tags($tarea->descripcion ?? ''))))
            <div class="prose dark:prose-invert max-w-none">
                {!! str($tarea->descripcion)->sanitizeHtml() !!}
            </div>
        @else
            <p class="text-sm text-gray-500 dark:text-gray-400">Esta tarea todavía no tiene descripción.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Subtareas">
        <livewire:checklist-manager :roadmap-item="$tarea" :key="'subtareas-'.$tarea->id" />
    </x-filament::section>

    <x-filament::section heading="Actividad">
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

</div>
