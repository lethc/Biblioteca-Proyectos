<x-filament-panels::page>
    <div class="companeros usuarios biblioteca">
        @if ($conPestanas)
            <x-filament::tabs label="Qué proyectos" class="pestanas">
                @foreach (['mios' => 'Mis proyectos', 'todos' => 'Todos los proyectos'] as $clave => $nombre)
                    <x-filament::tabs.item :active="$soloMios === ($clave === 'mios')" wire:click="$set('cuales', '{{ $clave }}')">{{ $nombre }}</x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>
        @endif

        <div class="barra">
            <x-filament::input.wrapper wire:key="buscar" prefix-icon="heroicon-m-magnifying-glass" inline-prefix>
                <x-filament::input inline-prefix type="search" wire:model.live.debounce.300ms="buscar"
                    placeholder="Nombre, descripción o persona" aria-label="Buscar proyectos" />
            </x-filament::input.wrapper>

            @foreach ($filtros as $campo => $filtro)
                @continue($filtro['opciones']->except(static::SIN_CATEGORIA)->isEmpty() && ! $this->{$campo})
                <x-filtro-de-lista wire:key="filtro-{{ $campo }}" :$campo :nombre="$filtro['nombre']" :opciones="$filtro['opciones']" :elegidas="$this->{$campo}" />
            @endforeach

            @if ($hayFiltros && $apartados->isNotEmpty())
                <x-filament::link tag="button" size="sm" wire:key="quitar" wire:click="quitarFiltros">Quitar filtros</x-filament::link>
            @endif

            <x-filament::icon-button wire:key="vista" class="vista" color="gray" wire:click="cambiarVista"
                :icon="$this->enGaleria() ? 'heroicon-o-list-bullet' : 'heroicon-o-squares-2x2'"
                :label="$this->enGaleria() ? 'Ver como lista' : 'Ver como galería'" :tooltip="$this->enGaleria() ? 'Ver como lista' : 'Ver como galería'" />
        </div>

        <div class="apartados" aria-live="polite">
            @forelse ($apartados as $clave => $apartado)
                <section wire:key="apartado-{{ $clave }}">
                    <header>
                        <h2>{{ $apartado['titulo'] }}</h2>
                        <span class="suave">{{ $apartado['total'] }}<span class="sr-only"> {{ $apartado['total'] === 1 ? 'proyecto' : 'proyectos' }}</span></span>
                    </header>

                    <ul @class(['galeria' => $this->enGaleria(), 'lista-de-proyectos' => ! $this->enGaleria(), $clave])>
                        @foreach ($apartado['proyectos'] as $proyecto)
                            @include($this->enGaleria() ? 'filament.resources.proyectos.pages.proyectos.tarjeta' : 'filament.resources.proyectos.pages.proyectos.fila', [
                                'url' => \App\Filament\Resources\Proyectos\ProyectoResource::getUrl('vista', ['record' => $proyecto]),
                                'va' => $proyecto->enLista(),
                                'tareas' => $proyecto->resumenTareas(),
                            ])
                        @endforeach
                    </ul>

                    @if ($apartado['total'] > $apartado['proyectos']->count())
                        <p class="mas">
                            <x-filament::button color="gray" size="sm" wire:click="verMas('{{ $clave }}')">
                                Ver más<span class="sr-only"> de «{{ $apartado['titulo'] }}»</span>
                            </x-filament::button>
                            <span class="suave ms-3">{{ $apartado['proyectos']->count() }} de {{ $apartado['total'] }}</span>
                        </p>
                    @endif
                </section>
            @empty
                @if ($hayFiltros)
                    <x-filament::empty-state icon="heroicon-o-magnifying-glass" icon-color="gray" heading="No hay resultados"
                        :description="$soloMios ? 'Prueba con otras palabras, quita los filtros o mira en «Todos los proyectos».' : 'Prueba con otras palabras o quita los filtros.'">
                        <x-slot name="footer">
                            <x-filament::button color="gray" wire:click="quitarFiltros">Quitar la búsqueda y los filtros</x-filament::button>
                        </x-slot>
                    </x-filament::empty-state>
                @elseif ($soloMios)
                    <x-filament::empty-state icon="heroicon-o-folder" icon-color="gray" heading="Todavía no participas en ningún proyecto"
                        description="Crea el tuyo, o mira los de los demás en «Todos los proyectos»." />
                @else
                    <x-filament::empty-state icon="heroicon-o-folder" icon-color="gray" heading="Todavía no hay proyectos"
                        description="Crea el primero: basta con el nombre." />
                @endif
            @endforelse
        </div>
    </div>
</x-filament-panels::page>
