@php
    use App\Filament\Resources\Grupos\GrupoResource;
    use App\Filament\Resources\Proyectos\ProyectoResource;
@endphp

<x-filament-panels::page>
    @if ($this->enTablero() && $grupos->isNotEmpty())
        <x-tablero :columnas="$grupos" relacion="usuarios" :sueltas="$sueltos" sin-columna="Sin grupo" buscar="Buscar a una persona" varias="personas"
            vacia="Nadie todavía" bandeja-vacia="No queda nadie" sacar="Suelta aquí a quien quieras sacar de su grupo"
            abrir="Ver su perfil" :url="fn ($persona) => \App\Filament\Resources\Users\UserResource::getUrl('view', ['record' => $persona])"
            menu="filament.resources.grupos.pages.menu-de-columna" />
    @else
        <div class="companeros usuarios grupos">
            @if ($grupos->isEmpty())
                <x-filament::empty-state icon="heroicon-o-user-group" icon-color="gray" heading="Todavía no hay grupos"
                    description="Crea el primero y elige quién trabaja en él." />
            @endif

            @foreach ($grupos as $grupo)
                <section wire:key="grupo-{{ $grupo->id }}">
                    <header>
                        <div>
                            <h2><x-muestra-de-color :color="$grupo->color" />{{ $grupo->nombre }}</h2>
                            @if ($grupo->descripcion)
                                <p class="suave">{{ $grupo->descripcion }}</p>
                            @endif
                        </div>
                        <x-filament::link size="sm" icon="heroicon-m-pencil" :href="GrupoResource::getUrl('edit', ['record' => $grupo])">
                            Editar<span class="sr-only"> {{ $grupo->nombre }}</span>
                        </x-filament::link>
                    </header>

                    <div class="dentro">
                        <div>
                            <ul>
                                @foreach ($grupo->usuarios as $persona)
                                    @include('filament.resources.grupos.pages.miembro', ['actual' => $grupo])
                                @endforeach
                            </ul>
                            <x-filament::link tag="button" size="sm" icon="heroicon-m-plus" wire:click="mountAction('anadir', { grupo: {{ $grupo->id }} })">
                                Añadir a alguien<span class="sr-only"> a {{ $grupo->nombre }}</span>
                            </x-filament::link>
                        </div>

                        <div class="trabajos">
                            <h3 class="suave">En qué trabajan</h3>
                            @forelse ($grupo->proyectos as $proyecto)
                                @php($va = $proyecto->enLista())
                                <div>
                                    <a href="{{ ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>
                                    <p class="suave">{{ $va['entrega'] ? "{$va['entrega']}. " : '' }}<span @class(['mal' => $va['color'] === 'danger'])>{{ $va['texto'] }}</span></p>
                                </div>
                            @empty
                                <p class="suave">Sin proyectos abiertos</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            @endforeach

            @if ($sueltos->isNotEmpty())
                <section wire:key="sin-grupo">
                    <header>
                        <div>
                            <h2>Sin grupo</h2>
                            <p class="suave">En Compañeros solo ven a la gente de sus proyectos.</p>
                        </div>
                    </header>
                    <ul class="sueltos">
                        @foreach ($sueltos as $persona)
                            @include('filament.resources.grupos.pages.miembro', ['actual' => null])
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif
</x-filament-panels::page>
