@props(['proyecto', 'caben' => 4, 'conNombre' => true])

@php
    $responsable = $proyecto->usuario;
    $equipo = $proyecto->miembros->sortBy('name')->prepend($responsable)->filter()->unique('id');
    // Un «+1» ocupa lo mismo que la foto que esconde.
    $visibles = $equipo->count() > $caben ? $equipo->take($caben - 1) : $equipo;
    $resto = $equipo->slice($visibles->count());
@endphp

@if ($responsable)
    <span {{ $attributes->class('flex min-w-0 max-w-full items-center gap-2') }}>
        <span aria-hidden="true" class="fotos-equipo flex shrink-0">
            @foreach ($visibles as $persona)
                <span title="{{ $persona->name }}{{ $persona->is($responsable) && $equipo->count() > 1 ? ' (responsable)' : '' }}">
                    <x-foto-persona :user="$persona" class="size-7 text-[0.625rem]" />
                </span>
            @endforeach

            @if ($resto->isNotEmpty())
                <span title="{{ $resto->pluck('name')->join(', ', ' y ') }}"
                    class="flex size-7 items-center justify-center bg-gray-200 text-[0.625rem] font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-100">
                    +{{ $resto->count() }}
                </span>
            @endif
        </span>

        <span @class(['truncate' => $conNombre, 'sr-only' => ! $conNombre])><span class="sr-only">Responsable: </span>{{ $responsable->name }}</span>

        @if ($equipo->count() > 1)
            <span class="sr-only">, con {{ $equipo->skip(1)->pluck('name')->join(', ', ' y ') }}</span>
        @endif
    </span>
@endif
