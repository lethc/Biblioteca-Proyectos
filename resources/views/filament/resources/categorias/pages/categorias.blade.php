@php
    use App\Filament\Resources\Categorias\CategoriaResource;
    use App\Filament\Resources\Categorias\Pages\ListCategorias;
    use App\Filament\Resources\Proyectos\ProyectoResource;
@endphp

<x-filament-panels::page>
    @if ($categorias->isEmpty())
        <x-filament::empty-state icon="heroicon-o-tag" icon-color="gray" heading="Todavía no hay categorías"
            description="Crea la primera para poder clasificar los proyectos.">
            <x-slot name="footer">{{ $this->crearAction }}</x-slot>
        </x-filament::empty-state>
    @else
        <x-con-indice titulo="Categorías" :abierta="$abierta">
            <x-slot name="indice">
                <ul>
                    @foreach ($categorias as $una)
                        <x-con-indice.entrada :clave="$una->id" :actual="$clave" :href="CategoriaResource::getUrl('index', ['categoria' => $una->id])">
                            <span><x-muestra-de-color :color="$una->color" />{{ $una->nombre }}</span>
                            <span class="cuantos">{{ $una->proyectos_count }}<span class="sr-only"> {{ $una->proyectos_count === 1 ? 'proyecto' : 'proyectos' }}</span></span>
                        </x-con-indice.entrada>
                    @endforeach
                    @if ($cuantosSueltos)
                        <x-con-indice.entrada :clave="ListCategorias::SUELTOS" :actual="$clave" :href="CategoriaResource::getUrl('index', ['categoria' => ListCategorias::SUELTOS])">
                            <span>Sin categoría</span>
                            <span class="cuantos">{{ $cuantosSueltos }}<span class="sr-only"> {{ $cuantosSueltos === 1 ? 'proyecto' : 'proyectos' }}</span></span>
                        </x-con-indice.entrada>
                    @endif
                </ul>
                <x-filament::link tag="button" size="sm" icon="heroicon-m-plus" class="crear" wire:click="mountAction('crear')">Nueva categoría</x-filament::link>
            </x-slot>

            <div class="titular">
                @if ($categoria)
                    <span class="color" style="background-color: {{ $categoria->color }}" aria-hidden="true"></span>
                @endif
                <div>
                    <h2>
                        {{ $categoria->nombre ?? 'Sin categoría' }}
                        @if ($categoria)
                            <x-filament::icon-button icon="heroicon-o-pencil" size="sm" label="Editar {{ $categoria->nombre }}" wire:click="mountAction('editar', { categoria: {{ $categoria->id }} })" />
                        @endif
                    </h2>
                    <p class="suave">{{ $categoria ? $categoria->descripcion : 'Elige una en cada proyecto y se guarda al momento.' }}</p>
                </div>
            </div>

            <section>
                <h3>Proyectos</h3>
                <ul class="filas">
                    @forelse ($proyectos as $proyecto)
                        <li class="proyecto" wire:key="proyecto-{{ $proyecto->id }}">
                            <a href="{{ ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>
                            <p class="suave">{{ $proyecto->estado?->getLabel() }}</p>
                            <p>{{ $proyecto->usuario?->name }}</p>
                            <x-cambiar-de-sitio :id="$proyecto->id" :actual="$categoria?->id" :opciones="$categorias->pluck('nombre', 'id')" vacio="Sin categoría" etiqueta="Categoría de {{ $proyecto->nombre }}" />
                        </li>
                    @empty
                        <li class="suave">Sin proyectos</li>
                    @endforelse
                </ul>

                @if ($cuantos > $proyectos->count())
                    <x-filament::link size="sm" class="ver-todos" :href="ProyectoResource::deCategoria($categoria?->id)">Ver los {{ $cuantos }} proyectos</x-filament::link>
                @endif

                @if ($categoria)
                    <div class="anadir" wire:key="traer-{{ $categoria->id }}">{{ $this->traer }}</div>
                @endif
            </section>

            @if ($categoria)
                <p class="borrar">
                    <x-filament::link tag="button" size="sm" color="danger" wire:click="mountAction('borrar', { categoria: {{ $categoria->id }} })">Borrar la categoría</x-filament::link>
                </p>
            @endif
        </x-con-indice>
    @endif
</x-filament-panels::page>
