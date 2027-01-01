@php
    use App\Filament\Resources\Grupos\GrupoResource;
    use App\Filament\Resources\Grupos\Pages\ListGrupos;
    use App\Filament\Resources\Proyectos\ProyectoResource;
    use App\Filament\Resources\Users\UserResource;
@endphp

<x-filament-panels::page>
    @if ($grupos->isEmpty() && $sueltos->isEmpty())
        <x-filament::empty-state icon="heroicon-o-user-group" icon-color="gray" heading="Todavía no hay grupos"
            description="Crea el primero y añade a quien trabaja en él.">
            <x-slot name="footer">{{ $this->crearAction }}</x-slot>
        </x-filament::empty-state>
    @else
        <x-con-indice titulo="Grupos" :abierta="$abierta">
            <x-slot name="indice">
                <ul>
                    @foreach ($grupos as $uno)
                        <x-con-indice.entrada :clave="$uno->id" :actual="$clave" :href="GrupoResource::getUrl('index', ['grupo' => $uno->id])">
                            <span><x-muestra-de-color :color="$uno->color" />{{ $uno->nombre }}</span>
                            <span class="cuantos">{{ $uno->usuarios_count }}<span class="sr-only"> {{ $uno->usuarios_count === 1 ? 'persona' : 'personas' }}</span></span>
                        </x-con-indice.entrada>
                    @endforeach
                    @if ($sueltos->isNotEmpty())
                        <x-con-indice.entrada :clave="ListGrupos::SUELTOS" :actual="$clave" :href="GrupoResource::getUrl('index', ['grupo' => ListGrupos::SUELTOS])">
                            <span>Sin grupo</span>
                            <span class="cuantos">{{ $sueltos->count() }}<span class="sr-only"> {{ $sueltos->count() === 1 ? 'persona' : 'personas' }}</span></span>
                        </x-con-indice.entrada>
                    @endif
                </ul>
                <x-filament::link tag="button" size="sm" icon="heroicon-m-plus" class="crear" wire:click="mountAction('crear')">Crear grupo</x-filament::link>
            </x-slot>

            <div class="titular">
                @if ($grupo)
                    <span class="color" style="background-color: {{ $grupo->color }}" aria-hidden="true"></span>
                @endif
                <div>
                    <h2>
                        {{ $grupo->nombre ?? 'Sin grupo' }}
                        @if ($grupo)
                            <x-filament::icon-button icon="heroicon-o-pencil" size="sm" label="Editar {{ $grupo->nombre }}" wire:click="mountAction('editar', { grupo: {{ $grupo->id }} })" />
                        @endif
                    </h2>
                    <p class="suave">{{ $grupo ? $grupo->descripcion : 'En Compañeros solo ven a la gente de sus proyectos.' }}</p>
                </div>
            </div>

            <section>
                <h3>Personas</h3>
                <ul class="filas">
                    @forelse ($personas as $persona)
                        <li class="persona" wire:key="persona-{{ $persona->id }}">
                            <x-foto-persona :user="$persona" class="size-10 text-sm" />
                            <div>
                                <a class="nombre" href="{{ UserResource::getUrl('index', ['usuario' => $persona->id]) }}">{{ $persona->name }}</a>
                                <p class="suave">{{ $persona->estaAprobado() ? '' : 'Sin acceso. ' }}{{ $persona->tecnologias->pluck('nombre')->sort()->join(', ') ?: 'Aún no ha dicho qué sabe' }}</p>
                            </div>
                            <p class="suave">{{ $persona->tareas->first()?->titulo ?? 'Sin tareas en marcha' }}</p>
                            <x-cambiar-de-sitio :id="$persona->id" :actual="$grupo?->id" :opciones="$grupos->pluck('nombre', 'id')" vacio="Sin grupo" etiqueta="Grupo de {{ $persona->name }}" />
                        </li>
                    @empty
                        <li class="suave">Todavía no hay nadie en este grupo.</li>
                    @endforelse
                </ul>

                @if ($grupo)
                    <div class="anadir" wire:key="anadir-{{ $grupo->id }}">{{ $this->anadir }}</div>
                    {{-- Con pocos, se añaden con un clic. Con muchos, se buscan por su nombre. --}}
                    @if ($sueltos->isNotEmpty() && $sueltos->count() <= 6)
                        <p class="suave sueltos">
                            Sin grupo:
                            @foreach ($sueltos as $suelto)
                                <button type="button" wire:key="suelto-{{ $suelto->id }}" wire:click="mover({{ $suelto->id }}, {{ $grupo->id }})"><span class="sr-only">Añadir a </span>{{ $suelto->name }}</button>
                            @endforeach
                        </p>
                    @endif
                @endif
            </section>

            @if ($grupo)
                <section>
                    <h3>En qué trabajan</h3>
                    <ul class="filas">
                        @forelse ($proyectos as $proyecto)
                            @php($va = $proyecto->enLista())
                            <li class="trabajo" wire:key="proyecto-{{ $proyecto->id }}">
                                <a href="{{ ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>
                                <p @class(['mal' => $va['color'] === 'danger'])>{{ $va['texto'] }}</p>
                                <p class="suave">{{ $va['entrega'] }}</p>
                            </li>
                        @empty
                            <li class="suave">Sin proyectos abiertos</li>
                        @endforelse
                    </ul>
                </section>

                <p class="borrar">
                    <x-filament::link tag="button" size="sm" color="danger" wire:click="mountAction('borrar', { grupo: {{ $grupo->id }} })">Borrar el grupo</x-filament::link>
                </p>
            @endif
        </x-con-indice>
    @endif
</x-filament-panels::page>
