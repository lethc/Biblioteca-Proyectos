@php
    use App\Filament\Pages\Dashboard;
    use App\Filament\Resources\Proyectos\ProyectoResource;
    use App\Support\Fecha;

    $visibles = $proyectos->take(Dashboard::FILAS + 1);
@endphp

<x-filament::section class="escritorio" :heading="$esAdmin ? 'Proyectos en marcha' : 'Mis proyectos'" :description="$resumenProyectos">
    @if ($proyectos->isEmpty())
        <p class="suave">Los que estén abiertos saldrán aquí, con su avance. <x-filament::link :href="ProyectoResource::getUrl('index')">Ver la galería</x-filament::link></p>
    @else
        @if ($visibles->contains(fn ($proyecto) => $proyecto->plazoGastado() !== null))
            <p class="leyenda" aria-hidden="true">
                <span><i class="hecho"></i>Hecho</span>
                <span><i class="plazo"></i>Por dónde va el plazo</span>
            </p>
        @endif

        <ul>
            @foreach ($visibles as $proyecto)
                @php
                    $avance = $proyecto->resumenTareas()['avance'];
                    $gastado = $proyecto->plazoGastado();
                    $situacion = $proyecto->situacion();
                    $equipo = $proyecto->equipo();
                @endphp
                <li class="fila se-abre proyecto" wire:key="proyecto-{{ $proyecto->id }}">
                    <div class="min-w-0">
                        <a class="abrir" href="{{ ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>
                        <p class="suave">{{ $proyecto->categoria?->nombre ?? 'Sin categoría' }}</p>
                    </div>
                    <div class="equipo" title="{{ $equipo->pluck('name')->join(', ', ' y ') }}">
                        <span class="sr-only">Equipo: {{ $equipo->pluck('name')->join(', ', ' y ') }}</span>
                        @foreach ($equipo->take($equipo->count() > 4 ? 3 : 4) as $persona)
                            <x-foto-persona :user="$persona" class="size-7 text-[0.625rem]" />
                        @endforeach
                        @if ($equipo->count() > 4)
                            <span class="suave" aria-hidden="true">+{{ $equipo->count() - 3 }}</span>
                        @endif
                    </div>
                    <div class="avance">
                        <p>
                            <span>{{ $avance }} %<span class="sr-only"> hecho{{ $gastado !== null ? ", con el {$gastado} % del plazo" : '' }}</span></span>
                            <span class="suave">{{ $proyecto->fecha_fin ? 'entrega el '.Fecha::corta($proyecto->fecha_fin) : 'sin fecha de entrega' }}</span>
                        </p>
                        <div class="relative">
                            <x-ficha.avance :valor="$avance" />
                            @if ($gastado !== null)
                                <i class="plazo" style="left: {{ $gastado }}%"></i>
                            @endif
                        </div>
                    </div>
                    <div class="final">
                        <div>
                            <p @class([
                                'suave' => $situacion['color'] === 'gray',
                                'text-danger-700 dark:text-danger-400' => $situacion['color'] === 'danger',
                                'text-warning-700 dark:text-warning-400' => $situacion['color'] === 'warning',
                                'text-success-800 dark:text-success-400' => $situacion['color'] === 'success',
                            ])>{{ $situacion['texto'] }}</p>
                            @if ($situacion['detalle'])
                                <p class="suave">{{ $situacion['detalle'] }}</p>
                            @endif
                        </div>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="flecha" />
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($proyectos->count() > $visibles->count())
            <x-filament::link class="mas" :href="ProyectoResource::getUrl('index')">Ver todos los proyectos</x-filament::link>
        @endif
    @endif
</x-filament::section>
