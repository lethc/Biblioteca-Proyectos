@php
    $resumen = $proyecto->resumenTareas();
    $proxima = $abiertas->first(fn ($tarea) => $tarea->fecha_fin !== null);
@endphp

@if ($resumen['total'] || $proyecto->fecha_fin)
    <dl class="cifras">

        @if ($resumen['total'])
            <div>
                <dt>Avance</dt>
                <dd class="cifra">{{ $resumen['avance'] }} %</dd>
                <dd>
                    <x-ficha.avance :valor="$resumen['avance']" class="my-2" />
                    {{ $resumen['estados']['completado'] }} de {{ trans_choice('{1} 1 tarea completada|[2,*] :count tareas completadas', $resumen['total']) }}
                </dd>
            </div>
        @endif

        @if ($proyecto->fecha_fin)
            <div>
                <dt>Entrega</dt>
                <dd class="cifra">{{ \App\Support\Fecha::larga($proyecto->fecha_fin) }}</dd>
                <dd>{{ $proyecto->avisoEntrega() }}</dd>
            </div>
        @endif

        @if ($proxima)
            <div>
                <dt>{{ $proxima->estaAtrasada() ? 'Lo más atrasado' : 'Lo próximo que vence' }}</dt>
                <dd class="cifra">{{ $proxima->titulo }}</dd>
                <dd @class(['text-danger-600 dark:text-danger-400' => $proxima->estaAtrasada()])>
                    {{ $proxima->responsable ? $proxima->responsable->name.', el' : 'El' }} {{ \App\Support\Fecha::larga($proxima->fecha_fin) }}
                </dd>
            </div>
        @endif

    </dl>
@endif
