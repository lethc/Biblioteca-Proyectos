@php
    use App\Filament\Pages\Dashboard;
    use App\Filament\Pages\Seguimiento;
@endphp

<x-filament::section class="escritorio" :heading="$titular" :description="$abiertas->isEmpty() ? null : $resumen">
    @if ($abiertas->isEmpty())
        <p class="suave">{{ $resumen }}</p>
    @else
        <ul>
            @foreach ($abiertas->take(Dashboard::FILAS) as $tarea)
                <li class="fila se-abre mia" wire:key="tarea-{{ $tarea->id }}">
                    <div class="min-w-0">
                        <button type="button" class="abrir" aria-haspopup="dialog" wire:click="mountAction('verTarea', { tarea: {{ $tarea->id }} })">{{ $tarea->titulo }}</button>
                        <p class="suave">{{ $tarea->proyecto->nombre }}</p>
                    </div>
                    <div class="marcha">
                        <p class="flex items-center justify-end gap-2">
                            <x-ficha.avance :valor="$tarea->progreso" class="w-14" />
                            <span>{{ $tarea->progreso }} %</span>
                        </p>
                        <p @class(['suave' => ! $tarea->estaAtrasada(), 'text-danger-700 dark:text-danger-400' => $tarea->estaAtrasada()])>{{ $tarea->textoEntrega() }}</p>
                    </div>
                    <div class="final">
                        <x-filament::button size="sm" color="gray" aria-label="Actualizar «{{ $tarea->titulo }}»" wire:click="mountAction('actualizar', { tarea: {{ $tarea->id }} })">
                            Actualizar
                        </x-filament::button>
                        <x-filament::button size="sm" aria-label="Completar «{{ $tarea->titulo }}»" wire:click="mountAction('completar', { tarea: {{ $tarea->id }} })">
                            Completar
                        </x-filament::button>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($abiertas->count() > Dashboard::FILAS)
            <x-filament::link class="mas" :href="Seguimiento::getUrl(['buscar' => auth()->user()->name])">Ver tus {{ $abiertas->count() }} tareas abiertas</x-filament::link>
        @endif
    @endif
</x-filament::section>
