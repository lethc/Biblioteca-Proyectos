<x-filament-panels::page>
    <div class="companeros usuarios">
        <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass" class="buscador">
            <x-filament::input type="search" wire:model.live.debounce.400ms="buscar" placeholder="Nombre, correo o grupo" aria-label="Buscar usuarios" />
        </x-filament::input.wrapper>

        @if ($pendientes->isNotEmpty())
            <section wire:key="seccion-pendientes">
                <header id="pendientes">
                    <h2>Por aprobar</h2>
                    @if ($pendientes->count() > 1 && $buscar === '')
                        <x-filament::button size="sm" color="gray" wire:click="mountAction('aprobarVarias')">Aprobar varias</x-filament::button>
                    @endif
                </header>
                <ul>
                    @foreach ($pendientes as $persona)
                        @include('filament.resources.users.pages.usuario', ['pendiente' => true])
                    @endforeach
                </ul>
            </section>
        @endif

        @foreach ($secciones as $titulo => $gente)
            <section wire:key="seccion-{{ $titulo }}">
                <header>
                    <h2>{{ $titulo }}</h2>
                    <p class="suave">{{ trans_choice('{1} 1 persona|[2,*] :count personas', $gente->count()) }}</p>
                </header>
                <ul>
                    @foreach ($gente as $persona)
                        @include('filament.resources.users.pages.usuario', ['pendiente' => false])
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($pendientes->isEmpty() && $secciones->isEmpty())
            <p class="suave">Nadie coincide con «{{ $buscar }}».</p>
        @endif
    </div>
</x-filament-panels::page>
