@php
    use App\Filament\Resources\Grupos\GrupoResource;
    use App\Filament\Resources\Proyectos\ProyectoResource;
@endphp

<x-filament-panels::page>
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
                            @php
                                $situacion = $proyecto->situacion();
                                $enPausa = $proyecto->estado === \App\Enums\Estado::Pausado;
                                $porEntregar = $proyecto->fecha_fin?->toDateString() >= \App\Models\RoadmapItem::hoy();
                                $atrasadas = $proyecto->resumenTareas()['atrasadas'];
                                $antes = match (true) {
                                    $enPausa && $atrasadas > 0 => 'En pausa. ',
                                    ! $enPausa && $porEntregar => 'Se entrega el '.\App\Support\Fecha::corta($proyecto->fecha_fin).'. ',
                                    default => '',
                                };
                            @endphp
                            <div>
                                <a href="{{ ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>
                                <p class="suave">{{ $antes }}<span @class(['mal' => $situacion['color'] === 'danger'])>{{ $atrasadas ? trans_choice('{1} 1 tarea atrasada|[2,*] :count tareas atrasadas', $atrasadas) : $situacion['texto'] }}</span></p>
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
</x-filament-panels::page>
