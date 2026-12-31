@php
    $proyecto = $getRecord();
    $portada = $proyecto->imagenes->first();
    $tecnologias = $proyecto->tecnologias->pluck('nombre')->unique();
    $tareas = $proyecto->resumenTareas();
@endphp

{{-- Toda la tarjeta es ya un enlace a la ficha: dentro no puede haber otros. --}}
<div class="tarjeta-proyecto flex h-full flex-col" style="--categoria: {{ $proyecto->categoria?->color ?? '#71717a' }}">

    <div class="portada aspect-video overflow-hidden">
        @if ($portada)
            <img src="{{ route('archivos.ver', $portada->ruta) }}" alt="" loading="lazy" class="size-full object-cover">
        @else
            <span aria-hidden="true" class="flex size-full items-center justify-center text-5xl font-semibold">
                {{ $proyecto->iniciales() }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-3 px-4 pt-4">

        <div class="flex flex-wrap gap-2">
            <x-filament::badge :color="$proyecto->estado->getColor()" :icon="$proyecto->estado->getIcon()">
                {{ $proyecto->estado->getLabel() }}
            </x-filament::badge>

            @if ($proyecto->categoria)
                <x-filament::badge :color="\Filament\Support\Colors\Color::hex($proyecto->categoria->color)">
                    {{ $proyecto->categoria->nombre }}
                </x-filament::badge>
            @endif
        </div>

        <div>
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $proyecto->nombre }}</h3>

            @if ($proyecto->tiene_descripcion)
                <p class="mt-1 line-clamp-2 text-sm text-gray-600 dark:text-gray-300">{{ $proyecto->descripcion }}</p>
            @endif
        </div>

        @if ($tecnologias->isNotEmpty())
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ $tecnologias->take(4)->join(', ') }}@if ($tecnologias->count() > 4) y {{ $tecnologias->count() - 4 }} más @endif
            </p>
        @endif

        <div class="mt-auto space-y-3">
            @if ($tareas['total'])
                <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <span class="sr-only">Avance:</span>
                    <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                        <span class="block h-full rounded-full bg-primary-600 dark:bg-primary-400" style="width: {{ $tareas['avance'] }}%"></span>
                    </span>
                    <span class="tabular-nums">{{ $tareas['avance'] }} %</span>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                <span class="flex max-w-full items-center gap-1.5">
                    @if ($proyecto->usuario)
                        <x-foto-persona :user="$proyecto->usuario" class="size-6 text-[0.625rem]" />
                        <span class="truncate">{{ $proyecto->usuario->name }}</span>
                        @if ($proyecto->miembros_count)
                            <span class="shrink-0">y {{ $proyecto->miembros_count }} más</span>
                        @endif
                    @endif
                </span>

                @if ($proyecto->fecha_fin)
                    <span class="shrink-0">Entrega {{ $proyecto->fecha_fin->format('d/m/y') }}</span>
                @endif
            </div>
        </div>

    </div>
</div>
