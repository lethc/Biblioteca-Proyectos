@php
    use App\Enums\Estado;

    $resumen = new \App\Support\ResumenDeTarea($tarea);
    $linea = new \App\Support\LineaDeTiempo($tarea->proyecto, $tarea);
    $tiempo = $linea->filas()->first();
    $actividad = $resumen->actividad();
    $color = $tarea->estado->getColor();
    $dias = fn (?int $dias) => $dias === null ? null : trans_choice('{1} 1 día|[2,*] :count días', $dias);
    $describir = ($describir ?? null)?->isVisible() ? $describir : null;
@endphp

<div class="detalle-tarea linea-de-tiempo">

    <div class="hechos">
        <p class="estado font-medium" style="--claro: var(--{{ $color }}-{{ $color === 'success' ? 800 : 700 }}); --oscuro: var(--{{ $color }}-400)">
            <x-filament::icon :icon="$tarea->estado->getIcon()" class="size-4" />
            {{ $tarea->estado->getLabel() }}
        </p>
        @if ($tarea->responsable)
            <p>
                <x-foto-persona :user="$tarea->responsable" class="size-7 text-[0.625rem]" />
                <span class="sr-only">Responsable:</span>
                {{ $tarea->responsable->name }}
            </p>
        @else
            <p class="suave">Sin asignar</p>
        @endif
        <p class="suave">Prioridad {{ $tarea->prioridad }}</p>
    </div>

    <div>
        {{-- Recibe el foco al abrir: si no, iría al campo de las subtareas y sacaría el teclado del móvil. --}}
        <h3 class="titular" tabindex="-1" autofocus>{{ $resumen->titular() }}</h3>
        @if ($fechasDichas = $resumen->fechas())
            <p class="suave">{{ $fechasDichas }}</p>
        @endif
        @if (in_array($tarea->estado, [Estado::EnProgreso, Estado::Pausado], true))
            <x-ficha.avance :valor="$tarea->progreso" class="mt-3" />
        @endif
    </div>

    @if ($tiempo && ($tiempo['previsto'] || $tiempo['real']))
        <dl class="tiempos">
            @foreach ([
                ['Previsto', 'previsto', $tiempo['previsto'], $tiempo['previstoTexto'], $dias($tarea->diasPrevistos())],
                ['Real', $tiempo['tardo'] ? 'real tardo' : 'real', $tiempo['real'], $tiempo['realTexto'], $dias($tarea->diasReales())],
            ] as [$nombre, $clase, $barra, $fechas, $cuantos])
                @if ($barra)
                    <div>
                        <dt class="suave">{{ $nombre }}</dt>
                        <dd class="cuanto"><span class="suave me-2">{{ $fechas }}</span> {{ $cuantos }}</dd>
                        <dd class="via" aria-hidden="true">
                            <span class="barra {{ $clase }}" style="inset-inline-start: {{ $barra[0] }}%; width: {{ $barra[1] }}%"></span>
                        </dd>
                    </div>
                @endif
            @endforeach
        </dl>
    @endif

    <livewire:checklist-manager :roadmap-item="$tarea" :key="'subtareas-'.$tarea->id" />

    @if ($tarea->tieneDescripcion())
        <section>
            <div class="rotulo">
                <h3>Descripción</h3>
                {{ $describir }}
            </div>
            <div class="texto-ficha prose prose-sm dark:prose-invert mt-3 max-w-[70ch]">
                {!! str($tarea->descripcion)->sanitizeHtml() !!}
            </div>
        </section>
    @endif

    <div class="pie">
        @php
            $ultima = $actividad->isEmpty() ? null
                : $actividad[0]['frase'].' el '.\App\Support\Fecha::larga($actividad[0]['cambio']->fecha).'.';
        @endphp
        @if ($actividad->count() === 1)
            <p class="suave">{{ $ultima }}</p>
        @elseif ($actividad->isNotEmpty())
            {{-- Livewire la cerraría al marcar una subtarea. --}}
            <details wire:ignore.self>
                <summary>
                    <span class="suave">{{ $ultima }}</span>
                    <span class="enlace si-plegada">Ver toda la actividad</span>
                    <span class="enlace si-abierta">Ocultar la actividad</span>
                </summary>
                <ol>
                    @foreach ($actividad as ['cambio' => $cambio, 'frase' => $frase])
                        <li>
                            <span class="suave">{{ \App\Support\Fecha::corta($cambio->fecha) }}</span>
                            <span>{{ $frase }}</span>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endif
        @unless ($tarea->tieneDescripcion())
            {{ $describir }}
        @endunless
    </div>

</div>
