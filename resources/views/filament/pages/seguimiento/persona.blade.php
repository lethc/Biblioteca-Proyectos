<li class="persona" wire:key="persona-{{ $user?->id ?? 0 }}">
    <div class="quien">
        @if ($user)
            <x-foto-persona :user="$user" class="size-7 text-[0.625rem]" />
            <h4>{{ $user->name }}</h4>
        @else
            <h4 class="suave">Nadie todavía</h4>
        @endif
    </div>

    @if ($tareas->isEmpty())
        <p class="libre">
            <span class="suave">Sin tareas abiertas</span>
            @if ($esAdmin && $user->estaAprobado() && $user->hasRole('practicante'))
                <x-filament::link tag="button" wire:click="mountAction('darTarea', { persona: {{ $user->id }} })">
                    Darle una<span class="sr-only"> a {{ $user->name }}</span>
                </x-filament::link>
            @endif
        </p>
    @else
        <ul class="tareas">
            @foreach ($tareas as $tarea)
                @php
                    $color = $tarea->estado->getColor();
                    $previstos = $tarea->diasPrevistos();
                    $reales = $tarea->diasReales();
                    $terminada = $tarea->estado === \App\Enums\Estado::Completado;
                @endphp
                <li class="tarea" wire:key="tarea-{{ $tarea->id }}"
                    title="{{ collect([$previstos ? trans_choice('{1} 1 día previsto|[2,*] :count días previstos', $previstos) : null, $reales ? trans_choice('{1} 1 día trabajado|[2,*] :count días trabajados', $reales) : null])->filter()->join(', ') }}">
                    <div class="titulo">
                        <button type="button" class="abrir" aria-haspopup="dialog" wire:click="mountAction('verTarea', { tarea: {{ $tarea->id }} })">{{ $tarea->titulo }}</button>
                        <p class="suave">{{ $tarea->proyecto->nombre }}</p>
                    </div>

                    <p class="estado" style="--claro: var(--{{ $color }}-{{ $color === 'success' ? 800 : 700 }}); --oscuro: var(--{{ $color }}-400)">
                        {{ $tarea->estado->getLabel() }}
                    </p>

                    @if ($terminada && $reales)
                        <p class="progreso font-medium">{{ trans_choice('{1} 1 día|[2,*] :count días', $reales) }}</p>
                        <p class="entrega suave">{{ $previstos ? trans_choice('{1} de 1 previsto|[2,*] de :count previstos', $previstos) : 'sin previsión' }}</p>
                    @else
                        <p class="progreso">
                            <x-ficha.avance :valor="$tarea->progreso" class="w-14" />
                            <span>{{ $tarea->progreso }} %</span>
                        </p>
                        <p @class(['entrega', 'suave' => ! $tarea->estaAtrasada(), 'text-danger-600 dark:text-danger-400' => $tarea->estaAtrasada()])>
                            {{ $tarea->textoEntrega() }}
                        </p>
                    @endif

                    <x-filament::icon icon="heroicon-m-chevron-right" class="flecha" />
                </li>
            @endforeach
        </ul>
    @endif

    @if ($user && $veTiempo)
        @php
            $tiempos = $user->tiempos();
            $diferencia = $tiempos['real'] - $tiempos['previsto'];
            $terminadas = $user->tareas->where('estado', \App\Enums\Estado::Completado)->count();
        @endphp
        <div class="tiempo" @if ($tiempos['tareas']) title="{{ $tiempos['previsto'] }} días previstos, {{ $tiempos['real'] }} reales" @endif>
            @if ($tiempos['tareas'])
                <p @class([
                    'font-medium',
                    'text-warning-700 dark:text-warning-400' => $diferencia > 0,
                    'text-success-800 dark:text-success-400' => $diferencia < 0,
                ])>
                    {{ $diferencia === 0 ? 'Justo lo previsto' : trans_choice('{1} 1 día|[2,*] :count días', abs($diferencia)).($diferencia > 0 ? ' más' : ' menos') }}
                </p>
                <p class="suave">{{ trans_choice('{1} en 1 terminada|[2,*] en :count terminadas', $tiempos['tareas']) }}</p>
            @else
                <p class="suave">{{ $terminadas ? 'Sin fechas que comparar' : 'Nada terminado' }}</p>
            @endif
        </div>
    @endif
</li>
