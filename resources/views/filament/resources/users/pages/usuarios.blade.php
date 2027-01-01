@php
    use App\Filament\Resources\Users\UserResource;
@endphp

<x-filament-panels::page>
    <x-con-indice titulo="Usuarios" :abierta="$abierta">
        <x-slot name="indice">
            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass" inline-prefix class="buscador">
                <x-filament::input type="search" inline-prefix wire:model.live.debounce.400ms="buscar" placeholder="Nombre, correo o grupo" aria-label="Buscar usuarios" />
            </x-filament::input.wrapper>

            @if ($pendientes->isNotEmpty())
                <h2 id="pendientes">Por aprobar</h2>
                <ul>
                    @foreach ($pendientes as $una)
                        <x-con-indice.entrada :clave="$una->id" :actual="$clave" :href="UserResource::getUrl('index', ['usuario' => $una->id])">
                            <span class="persona"><x-foto-persona :user="$una" class="size-6 text-[.625rem]" />{{ $una->name }}</span>
                        </x-con-indice.entrada>
                    @endforeach
                </ul>
                @if ($pendientes->count() > 1 && $buscar === '')
                    <x-filament::link tag="button" size="sm" icon="heroicon-m-check" class="crear" wire:click="mountAction('aprobarVarias')">Aprobar varias</x-filament::link>
                @endif
            @endif

            @foreach ($secciones as $titulo => $gente)
                <h2 wire:key="seccion-{{ $titulo }}">{{ $titulo }}</h2>
                <ul wire:key="gente-{{ $titulo }}">
                    @foreach ($gente as $una)
                        <x-con-indice.entrada :clave="$una->id" :actual="$clave" :href="UserResource::getUrl('index', ['usuario' => $una->id])">
                            <span class="persona"><x-foto-persona :user="$una" class="size-6 text-[.625rem]" />{{ $una->name }}{{ $una->is(auth()->user()) ? ' (tú)' : '' }}</span>
                        </x-con-indice.entrada>
                    @endforeach
                </ul>
            @endforeach

            @if (! $persona)
                <p class="suave">Nadie coincide con «{{ $buscar }}».</p>
            @endif
        </x-slot>

        @if ($persona)
            @include('filament.resources.users.pages.ficha')
        @endif
    </x-con-indice>
</x-filament-panels::page>
