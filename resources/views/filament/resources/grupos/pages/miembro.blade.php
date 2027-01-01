@php
    $otros = $actual ? $grupos->except($actual->id) : $grupos;
    // Con pocos grupos, colocar a alguien es un clic; con más, los botones no caben.
    $deUnClic = ! $actual && $grupos->count() <= 4;
@endphp

<li class="miembro" wire:key="persona-{{ $persona->id }}">
    <x-foto-persona :user="$persona" class="size-10 text-sm" />

    <div class="nombre">
        <h3><a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('view', ['record' => $persona]) }}">{{ $persona->name }}</a></h3>
        <p class="suave">
            {{ $persona->estaAprobado() ? '' : 'Sin acceso. ' }}{{ $persona->tecnologias->pluck('nombre')->sort()->join(', ') ?: 'Aún no ha dicho qué sabe' }}
        </p>
    </div>

    @if ($deUnClic)
        <div class="destinos">
            @foreach ($otros as $grupo)
                <x-filament::button size="sm" color="gray" wire:click="mover({{ $persona->id }}, {{ $grupo->id }})">
                    <span class="sr-only">Poner a {{ $persona->name }} en </span><x-muestra-de-color :color="$grupo->color" />{{ $grupo->nombre }}
                </x-filament::button>
            @endforeach
        </div>
    @elseif ($actual || $otros->isNotEmpty())
        <x-filament::dropdown placement="bottom-end" teleport max-height="20rem">
            <x-slot name="trigger">
                <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" color="gray" label="Cambiar de grupo a {{ $persona->name }}" />
            </x-slot>
            @if ($otros->isNotEmpty())
                <x-filament::dropdown.header>{{ $actual ? 'Mover a' : 'Poner en' }}</x-filament::dropdown.header>
                <x-filament::dropdown.list>
                    @foreach ($otros as $grupo)
                        <x-filament::dropdown.list.item x-on:click="close" wire:click="mover({{ $persona->id }}, {{ $grupo->id }})">
                            <x-muestra-de-color :color="$grupo->color" />{{ $grupo->nombre }}
                        </x-filament::dropdown.list.item>
                    @endforeach
                </x-filament::dropdown.list>
            @endif
            @if ($actual)
                <x-filament::dropdown.list>
                    <x-filament::dropdown.list.item icon="heroicon-o-user-minus" x-on:click="close" wire:click="mover({{ $persona->id }})">Quitar del grupo</x-filament::dropdown.list.item>
                </x-filament::dropdown.list>
            @endif
        </x-filament::dropdown>
    @endif
</li>
