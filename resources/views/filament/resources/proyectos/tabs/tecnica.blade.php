@php
    $proyecto = $this->record;
    $areas = collect($proyecto->areasConDatos());
    $entornos = array_filter([
        'Aplicación' => $proyecto->deploy_produccion,
        'Desarrollo' => $proyecto->deploy_desarrollo,
        'Pruebas' => $proyecto->deploy_qa,
    ]);
    // El primero es el que casi todos buscan: lleva el botón principal y dice qué abre.
    $abrir = ['Aplicación' => 'Abrir la aplicación', 'Desarrollo' => 'Abrir la versión de desarrollo', 'Pruebas' => 'Abrir la versión de pruebas'];
    $hayArquitectura = $proyecto->tiene_arquitectura || $proyecto->arquitectura_url || $proyecto->arquitectura_archivo;
    $hayResponsables = $areas->contains(fn (array $area) => $area['responsable'] !== null);
    $hayEnlaces = $areas->contains(fn (array $area) => $area['enlaces'] !== []);
@endphp

@if ($entornos || $proyecto->repositorio_url)
    <div class="flex flex-wrap gap-3">
        @foreach ($entornos as $nombre => $enlace)
            <x-filament::button tag="a" :href="$enlace" target="_blank" rel="noopener" icon="heroicon-m-arrow-top-right-on-square" :color="$loop->first ? 'primary' : 'gray'">
                {{ $loop->first ? $abrir[$nombre] : $nombre }}
            </x-filament::button>
        @endforeach

        @if ($proyecto->repositorio_url)
            <x-filament::button tag="a" :href="$proyecto->repositorio_url" target="_blank" rel="noopener" icon="heroicon-m-code-bracket" color="gray">
                Código
            </x-filament::button>
        @endif
    </div>
@endif

@if (! $hayArquitectura && $areas->isEmpty() && ! $entornos)
    <x-ficha.vacio :enlace="$editar" accion="Completar la ficha técnica" icono="heroicon-o-cpu-chip">
        Todavía no hay datos de arquitectura, tecnologías ni despliegue.
    </x-ficha.vacio>
@endif

@if ($hayArquitectura)
    <x-ficha.apartado titulo="Cómo está hecho">
        @if ($proyecto->tiene_arquitectura)
            <div class="texto-ficha prose max-w-prose dark:prose-invert prose-a:text-primary-600 dark:prose-a:text-primary-400">
                {!! str($proyecto->arquitectura_descripcion)->sanitizeHtml() !!}
            </div>
        @endif

        @if ($proyecto->arquitectura_url || $proyecto->arquitectura_archivo)
            <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
                @if ($proyecto->arquitectura_url)
                    <x-ficha.enlace-corto :href="$proyecto->arquitectura_url">Ver el diagrama</x-ficha.enlace-corto>
                @endif
                @if ($proyecto->arquitectura_archivo)
                    <x-ficha.enlace-corto :href="route('archivos.ver', $proyecto->arquitectura_archivo)">Ver el documento</x-ficha.enlace-corto>
                @endif
            </div>
        @endif
    </x-ficha.apartado>
@endif

@if ($areas->isNotEmpty())
    <x-filament::section aria-label="Partes del proyecto" class="areas-ficha">
        <table>
            <thead class="sr-only">
                <tr>
                    <th scope="col">Parte</th>
                    <th scope="col">Tecnologías</th>
                    @if ($hayResponsables)
                        <th scope="col">Responsable</th>
                    @endif
                    @if ($hayEnlaces)
                        <th scope="col">Enlaces</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach ($areas as $nombre => $area)
                    <tr>
                        <th scope="row">{{ $nombre }}</th>

                        <td>
                            @if ($area['tecnologias']->isNotEmpty())
                                <ul class="flex flex-wrap gap-x-6 gap-y-2">
                                    @foreach ($area['tecnologias'] as $tecnologia)
                                        <li class="flex items-center gap-2 font-medium">
                                            <img src="{{ $tecnologia->icon_url }}" alt="" class="size-4.5" loading="lazy" onerror="this.remove()">
                                            {{ $tecnologia->nombre }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </td>

                        @if ($hayResponsables)
                            <td class="responsable">
                                @if ($area['responsable'])
                                    <span class="flex items-center gap-2">
                                        <x-foto-persona :user="$area['responsable']" class="size-7 text-[0.625rem]" />
                                        {{ $area['responsable']->name }}
                                    </span>
                                @endif
                            </td>
                        @endif

                        @if ($hayEnlaces)
                            <td class="enlaces">
                                @if ($area['enlaces'])
                                    <div class="flex flex-wrap gap-x-5 gap-y-1">
                                        @foreach ($area['enlaces'] as $titulo => $enlace)
                                            <x-ficha.enlace-corto :href="$enlace">{{ $titulo }}</x-ficha.enlace-corto>
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
@endif
