@php
    $resumen = $proyecto->resumenTareas();
    $gastado = $proyecto->plazoGastado();
    $filas = $linea->filas();
    $hoy = $linea->hoy();
    $titular = $resumen['total'] === 0
        ? 'Todas las tareas están canceladas'
        : $resumen['avance'].' % hecho'.($gastado !== null ? " con el {$gastado} % del plazo" : '');
    $entrega = $proyecto->fecha_fin
        ? implode('. ', array_filter(['Entrega el '.\App\Support\Fecha::larga($proyecto->fecha_fin), $proyecto->avisoEntrega()])).'.'
        : null;
@endphp

<x-filament::section :heading="$titular" :description="$entrega" class="linea-de-tiempo">

    @if ($linea->tieneFechas())
        <div class="leyenda" aria-hidden="true">
            <span><i class="previsto"></i>Previsto</span>
            <span><i class="real"></i>Real</span>
            @if ($filas->contains('tardo', true))
                <span><i class="real tardo"></i>Más de lo previsto</span>
            @endif
            @if ($hoy !== null)
                <span><i class="hoy"></i>Hoy</span>
            @endif
        </div>

        <div class="fila marcas" aria-hidden="true">
            <div class="carril">
                @foreach ($linea->marcas() as $marca)
                    <span style="inset-inline-start: {{ $marca['posicion'] }}%">{{ $marca['texto'] }}</span>
                @endforeach
            </div>
        </div>
    @else
        <p class="mb-2 text-sm text-gray-500 dark:text-gray-400">
            Las tareas todavía no tienen fechas. Al ponerlas, aquí se verá cuánto se previó y cuánto se tardó.
        </p>
    @endif

    <ul>
        @foreach ($filas as ['tarea' => $tarea, 'previsto' => $previsto, 'real' => $real, 'tardo' => $tardo, 'detalle' => $detalle])
            @php
                $color = $tarea->estado->getColor();
                $dias = $tarea->diasReales();
                $abierta = in_array($tarea->estado, \App\Enums\Estado::abiertos(), true);
            @endphp
            <li class="fila">
                <div class="tarea">
                    @if ($tarea->responsable)
                        <span title="{{ $tarea->responsable->name }}">
                            <x-foto-persona :user="$tarea->responsable" class="size-7 text-[0.625rem]" />
                        </span>
                        <span class="sr-only">{{ $tarea->responsable->name }}:</span>
                    @endif
                    <div class="min-w-0">
                        <p class="font-medium text-gray-950 dark:text-white">{{ $tarea->titulo }}</p>
                        <p class="estado" style="--claro: var(--{{ $color }}-{{ $color === 'success' ? 800 : 700 }}); --oscuro: var(--{{ $color }}-400)">
                            {{ $tarea->estado->getLabel() }}
                        </p>
                    </div>
                </div>

                @if ($linea->tieneFechas())
                    <div class="carril" title="{{ $detalle }}">
                        <span class="sr-only">{{ $detalle }}</span>
                        @if ($previsto)
                            <span class="barra previsto" style="inset-inline-start: {{ $previsto[0] }}%; width: {{ $previsto[1] }}%"></span>
                        @endif
                        @if ($real)
                            <span @class(['barra real', 'tardo' => $tardo]) style="inset-inline-start: {{ $real[0] }}%; width: {{ $real[1] }}%"></span>
                        @endif
                        @if ($hoy !== null)
                            <span class="hoy" style="inset-inline-start: {{ $hoy }}%"></span>
                        @endif
                    </div>
                @endif

                <div class="dato">
                    @if ($abierta)
                        <p class="font-medium">{{ $tarea->progreso }} %</p>
                        <p @class(['text-danger-600 dark:text-danger-400' => $tarea->estaAtrasada(), 'suave' => ! $tarea->estaAtrasada()])>
                            @if ($tarea->fecha_fin)
                                {{ $tarea->estaAtrasada() ? 'venció' : 'vence' }} el {{ \App\Support\Fecha::corta($tarea->fecha_fin) }}
                            @else
                                sin fecha
                            @endif
                        </p>
                    @elseif ($dias !== null)
                        <p class="font-medium">{{ trans_choice('{1} 1 día|[2,*] :count días', $dias) }}</p>
                        @if ($previstos = $tarea->diasPrevistos())
                            <p class="suave">{{ trans_choice('{1} de 1 previsto|[2,*] de :count previstos', $previstos) }}</p>
                        @endif
                    @else
                        <p class="suave"><span aria-hidden="true">—</span><span class="sr-only">Sin días anotados</span></p>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>

</x-filament::section>
