<x-filament-panels::page>
    @if (! $equipo->hayTareas() && ! $esAdmin)
        <x-filament::empty-state icon="heroicon-o-clipboard-document-check" icon-color="gray"
            heading="Todavía no hay tareas" description="Aquí saldrá en qué está cada uno, con sus fechas." />
    @else
        <x-filament::section class="seguimiento"
            :heading="$equipo->hayTareas() ? $equipo->titular() : 'Todavía no hay tareas'"
            :description="$equipo->hayTareas() ? $equipo->resumen() : 'Aquí saldrá en qué está cada uno, con sus fechas.'">

            <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Qué se ve">
                @foreach (['todos' => 'Todos', 'atrasos' => 'Con atrasos', 'libres' => 'Libres'] as $clave => $nombre)
                    @continue($clave !== 'todos' && $clave !== $quienes && ! $cuentas[$clave])
                    <x-filtro :activo="$quienes === $clave" :total="$cuentas[$clave]" :peligro="$clave === 'atrasos'"
                        wire:key="filtro-{{ $clave }}" wire:click="$set('quienes', '{{ $clave }}')">{{ $nombre }}</x-filtro>
                @endforeach

                {{-- Los botones de antes van y vienen: sin identidad propia, las listas perderían lo elegido. --}}
                <x-filament::input.wrapper wire:key="elegir-tareas" class="max-sm:flex-1">
                    <x-filament::input.select wire:model.live="tareas" aria-label="Qué tareas">
                        <option value="abiertas">Abiertas</option>
                        <option value="todas">Todas las tareas</option>
                        @foreach ($opciones as $titulo => $lista)
                            <optgroup label="{{ $titulo }}">
                                @foreach ($lista as $valor => $nombre)
                                    <option value="{{ $valor }}">{{ $nombre }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>

                @if (count($equipo->grupos()) > 1)
                    <x-filament::input.wrapper wire:key="elegir-grupo" class="max-sm:flex-1">
                        <x-filament::input.select wire:model.live="grupo" aria-label="Grupo">
                            <option value="">Todos los grupos</option>
                            @foreach ($equipo->grupos() as $nombre)
                                <option value="{{ $nombre }}">{{ $nombre }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                @endif

                <x-filament::input.wrapper wire:key="buscar" prefix-icon="heroicon-m-magnifying-glass" inline-prefix class="min-w-44 flex-1 max-sm:basis-full">
                    <x-filament::input inline-prefix type="search" wire:model.live.debounce.300ms="buscar"
                        placeholder="Tarea o persona" aria-label="Buscar una tarea, un proyecto o a una persona" />
                </x-filament::input.wrapper>
            </div>

            <div aria-live="polite">
                @forelse ($grupos as $nombre => $personas)
                    <h3 class="grupo">{{ $nombre }}</h3>
                    <ul>
                        @foreach ($personas as $persona)
                            @include('filament.pages.seguimiento.persona', [
                                'user' => $persona['user'],
                                'tareas' => $persona['tareas'],
                                'veTiempo' => $esAdmin || $persona['user']?->is(auth()->user()),
                            ])
                        @endforeach
                    </ul>
                @empty
                    <div class="pt-10 pb-4 text-center">
                        <p class="mb-3 text-gray-600 dark:text-gray-400">Nada coincide con lo que buscas.</p>
                        <x-filament::button color="gray" size="sm" wire:click="quitarFiltros">Quitar los filtros</x-filament::button>
                    </div>
                @endforelse
            </div>

            <p class="nota">
                A la derecha, {{ $esAdmin ? 'los días que cada uno tardó de más o de menos' : 'los días que tardaste de más o de menos' }}
                en las tareas terminadas que tienen fechas previstas y reales. Las pausas no cuentan.
            </p>
        </x-filament::section>
    @endif
</x-filament-panels::page>
