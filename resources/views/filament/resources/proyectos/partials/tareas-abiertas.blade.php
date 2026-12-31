<x-ficha.apartado titulo="Tareas abiertas">
    <x-slot:enlace>
        <x-filament::link tag="button" wire:click="$set('tab', 'roadmap')">
            {{ trans_choice('{1} Ver la tarea en el tiempo|[2,*] Ver las :count tareas', $total) }}
        </x-filament::link>
    </x-slot:enlace>

    @if ($abiertas->isEmpty())
        <p class="text-sm text-gray-500 dark:text-gray-400">No queda ninguna: están todas cerradas.</p>
    @else
        <ul class="divide-y divide-gray-200 text-sm dark:divide-white/10">
            @foreach ($abiertas->take(5) as $tarea)
                <li class="flex items-center gap-3 py-3 first:pt-0">
                    @if ($tarea->responsable)
                        <x-foto-persona :user="$tarea->responsable" class="size-7 text-[0.625rem]" />
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="font-medium text-gray-950 dark:text-white">{{ $tarea->titulo }}</p>
                        <p class="text-gray-500 dark:text-gray-400">
                            {{ $tarea->responsable?->name ?? 'Sin responsable' }}, {{ mb_strtolower($tarea->estado->getLabel()) }}
                        </p>
                    </div>

                    <span class="hidden w-28 shrink-0 sm:block">
                        <span class="sr-only">{{ $tarea->progreso }} % hecho</span>
                        <x-ficha.avance :valor="$tarea->progreso" />
                    </span>

                    <span @class([
                        'w-28 shrink-0 text-end',
                        'text-danger-600 dark:text-danger-400' => $tarea->estaAtrasada(),
                        'text-gray-600 dark:text-gray-300' => ! $tarea->estaAtrasada(),
                    ])>
                        @if ($tarea->fecha_fin)
                            {{ $tarea->estaAtrasada() ? 'Venció' : 'Vence' }} el {{ \App\Support\Fecha::corta($tarea->fecha_fin) }}
                        @else
                            Sin fecha
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>

        @if ($abiertas->count() > 5)
            <p class="border-t border-gray-200 pt-3 text-sm text-gray-500 dark:border-white/10 dark:text-gray-400">
                Y {{ $abiertas->count() - 5 }} más.
            </p>
        @endif
    @endif
</x-ficha.apartado>
