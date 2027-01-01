<x-filament-panels::page>
    <div class="companeros">
        @if ($grupo && $delGrupo->isNotEmpty())
            <section>
                <h2>Tu grupo: {{ $grupo->nombre }}</h2>
                <ul>
                    @foreach ($delGrupo as $persona)
                        @include('filament.pages.companeros.persona', ['proyectos' => collect()])
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($deFuera->isNotEmpty())
            <section>
                <h2>{{ $delGrupo->isNotEmpty() ? 'También trabajas con' : 'Trabajas con' }}</h2>
                <ul>
                    @foreach ($deFuera as $persona)
                        @include('filament.pages.companeros.persona', [
                            'proyectos' => $enComun->filter(fn ($proyecto) => $proyecto->user_id === $persona->id || $proyecto->miembros->contains($persona)),
                        ])
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($delGrupo->isEmpty())
            @php
                $titulo = $grupo ? 'De momento solo estás tú en el grupo' : 'Todavía no perteneces a un grupo';
                $detalle = $grupo
                    ? 'Cuando entre alguien más en '.$grupo->nombre.', aparecerá aquí.'
                    : 'Cuando un administrador te asigne a uno, aquí aparecerán tus compañeros.';
            @endphp
            @if ($deFuera->isEmpty())
                <x-filament::empty-state icon="heroicon-o-user-group" icon-color="gray" :heading="$titulo" :description="$detalle" />
            @else
                <p class="suave">{{ $titulo }}. {{ $detalle }}</p>
            @endif
        @endif
    </div>
</x-filament-panels::page>
