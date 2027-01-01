@php
    use App\Filament\Resources\Proyectos\ProyectoResource;
@endphp

<x-filament-panels::page>
    @if ($this->enTablero() && $categorias->isNotEmpty())
        <x-tablero :columnas="$categorias" relacion="proyectos" :sueltas="$sueltos" sin-columna="Sin categoría" buscar="Buscar un proyecto" varias="proyectos"
            vacia="Sin proyectos" bandeja-vacia="No queda ninguno" sacar="Suelta aquí un proyecto para quitarle la categoría"
            abrir="Abrir el proyecto" :url="fn ($proyecto) => ProyectoResource::getUrl('vista', ['record' => $proyecto])"
            menu="filament.resources.categorias.pages.menu-de-columna" />
    @else
        <div class="companeros usuarios categorias">
            @if ($categorias->isEmpty())
                <x-filament::empty-state icon="heroicon-o-tag" icon-color="gray" heading="Todavía no hay categorías"
                    description="Crea la primera para poder clasificar los proyectos." />
            @endif

            @foreach ($categorias as $categoria)
                <section wire:key="categoria-{{ $categoria->id }}">
                    <header>
                        <div>
                            <h2><x-muestra-de-color :color="$categoria->color" />{{ $categoria->nombre }}</h2>
                            @if ($categoria->descripcion)
                                <p class="suave">{{ $categoria->descripcion }}</p>
                            @endif
                        </div>
                        <div class="enlaces">
                            <x-filament::link tag="button" size="sm" icon="heroicon-m-pencil" wire:click="mountAction('editar', { categoria: {{ $categoria->id }} })">
                                Editar<span class="sr-only"> {{ $categoria->nombre }}</span>
                            </x-filament::link>
                            <x-filament::link tag="button" size="sm" color="gray" icon="heroicon-m-trash" wire:click="mountAction('eliminar', { categoria: {{ $categoria->id }} })">
                                Eliminar<span class="sr-only"> {{ $categoria->nombre }}</span>
                            </x-filament::link>
                        </div>
                    </header>

                    @if ($categoria->proyectos->isEmpty())
                        <p class="suave nada">Sin proyectos</p>
                    @else
                        <ul>
                            @foreach ($categoria->proyectos as $proyecto)
                                @include('filament.resources.categorias.pages.proyecto', ['actual' => $categoria])
                            @endforeach
                        </ul>
                    @endif

                    @if ($categoria->proyectos_count > $categoria->proyectos->count())
                        <p class="ver-todos">
                            <x-filament::link size="sm" :href="ProyectoResource::deCategoria($categoria->id)">
                                Ver los {{ $categoria->proyectos_count }}<span class="sr-only"> proyectos de {{ $categoria->nombre }}</span>
                            </x-filament::link>
                        </p>
                    @endif
                </section>
            @endforeach

            @if ($sueltos->isNotEmpty() && $categorias->isNotEmpty())
                <section wire:key="sin-categoria">
                    <header>
                        <div>
                            <h2>Sin categoría</h2>
                            <p class="suave">Elige una y se guarda al momento.</p>
                        </div>
                    </header>

                    <ul>
                        @foreach ($sueltos as $proyecto)
                            @include('filament.resources.categorias.pages.proyecto', ['actual' => null])
                        @endforeach
                    </ul>

                    @if ($cuantosSueltos > $sueltos->count())
                        <p class="ver-todos">
                            <x-filament::link size="sm" :href="ProyectoResource::deCategoria(null)">
                                Ver los {{ $cuantosSueltos }}<span class="sr-only"> proyectos sin categoría</span>
                            </x-filament::link>
                        </p>
                    @endif
                </section>
            @endif
        </div>
    @endif
</x-filament-panels::page>
