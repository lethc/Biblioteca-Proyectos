@php
    $otras = $actual ? $categorias->except($actual->id) : $categorias;
    // Con pocas categorías, colocar un proyecto es un clic; con más, los botones no caben.
    $deUnClic = ! $actual && $categorias->count() <= 6;
@endphp

<li @class(['proyecto', 'suelto' => $deUnClic]) wire:key="proyecto-{{ $proyecto->id }}">
    @if ($deUnClic)
        <div>
            <h3><a href="{{ \App\Filament\Resources\Proyectos\ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a></h3>
            <p class="suave">{{ collect([$proyecto->estado?->getLabel(), $proyecto->usuario?->name])->filter()->join(', ') }}</p>
        </div>
        <div class="destinos">
            @foreach ($otras as $categoria)
                <x-filament::button size="sm" color="gray" wire:click="mover({{ $proyecto->id }}, {{ $categoria->id }})">
                    <span class="sr-only">Poner {{ $proyecto->nombre }} en </span><x-muestra-de-color :color="$categoria->color" />{{ $categoria->nombre }}
                </x-filament::button>
            @endforeach
        </div>
    @else
        <h3><a href="{{ \App\Filament\Resources\Proyectos\ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a></h3>
        <p class="suave">{{ $proyecto->estado?->getLabel() }}</p>
        <p class="lleva">
            @if ($proyecto->usuario)
                <x-foto-persona :user="$proyecto->usuario" class="size-6 text-[.625rem]" />{{ $proyecto->usuario->name }}
            @endif
        </p>
        <x-filament::dropdown placement="bottom-end" teleport max-height="20rem">
            <x-slot name="trigger">
                <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" color="gray" label="Cambiar de categoría {{ $proyecto->nombre }}" />
            </x-slot>
            @if ($otras->isNotEmpty())
                <x-filament::dropdown.header>{{ $actual ? 'Mover a' : 'Poner en' }}</x-filament::dropdown.header>
                <x-filament::dropdown.list>
                    @foreach ($otras as $categoria)
                        <x-filament::dropdown.list.item x-on:click="close" wire:click="mover({{ $proyecto->id }}, {{ $categoria->id }})">
                            <x-muestra-de-color :color="$categoria->color" />{{ $categoria->nombre }}
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            @endif
            @if ($actual)
                <x-filament::dropdown.list>
                    <x-filament::dropdown.list.item icon="heroicon-o-x-mark" x-on:click="close" wire:click="mover({{ $proyecto->id }})">Dejar sin categoría</x-filament::dropdown.list.item>
                </x-filament::dropdown.list>
            @endif
        </x-filament::dropdown>
    @endif
</li>
