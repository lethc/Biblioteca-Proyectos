@php
    $proyecto = $this->record;
    $areas = $proyecto->areasConDatos();
    $entornos = array_filter([
        'Producción' => $proyecto->deploy_produccion,
        'Desarrollo' => $proyecto->deploy_desarrollo,
        'Pruebas (QA)' => $proyecto->deploy_qa,
    ]);
    $hayArquitectura = $proyecto->tiene_arquitectura || $proyecto->arquitectura_url || $proyecto->arquitectura_archivo;
@endphp

@if (! $hayArquitectura && ! $areas && ! $entornos)
    <x-ficha.vacio :enlace="$editar" accion="Completar la ficha técnica">
        Todavía no hay datos de arquitectura, tecnologías ni despliegue.
    </x-ficha.vacio>
@endif

@if ($hayArquitectura)
    <x-filament::section heading="Arquitectura">
        <div class="space-y-4">

            @if ($proyecto->tiene_arquitectura)
                <div class="prose max-w-none dark:prose-invert prose-a:text-primary-600 dark:prose-a:text-primary-400">
                    {!! str($proyecto->arquitectura_descripcion)->sanitizeHtml() !!}
                </div>
            @endif

            @if ($proyecto->arquitectura_url || $proyecto->arquitectura_archivo)
                <div class="grid gap-3 md:grid-cols-2">
                    @if ($proyecto->arquitectura_url)
                        <x-ficha.enlace :href="$proyecto->arquitectura_url">Diagrama</x-ficha.enlace>
                    @endif
                    @if ($proyecto->arquitectura_archivo)
                        <x-ficha.enlace :href="route('archivos.ver', $proyecto->arquitectura_archivo)">Documento</x-ficha.enlace>
                    @endif
                </div>
            @endif

        </div>
    </x-filament::section>
@endif

@if ($areas)
    <div class="grid gap-6 md:grid-cols-2">
        @foreach ($areas as $nombre => $area)
            <x-filament::section :heading="$nombre" class="min-w-0">
                <div class="space-y-4">

                    @if ($area['tecnologias']->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($area['tecnologias'] as $tecnologia)
                                <x-tecnologia-badge :tecnologia="$tecnologia" />
                            @endforeach
                        </div>
                    @endif

                    @if ($area['responsable'])
                        <p class="text-sm">
                            <span class="text-gray-500 dark:text-gray-400">Responsable:</span>
                            {{ $area['responsable']->name }}
                        </p>
                    @endif

                    @foreach ($area['enlaces'] as $titulo => $enlace)
                        <x-ficha.enlace :href="$enlace">{{ $titulo }}</x-ficha.enlace>
                    @endforeach

                </div>
            </x-filament::section>
        @endforeach
    </div>
@endif

@if ($entornos)
    <x-filament::section heading="Despliegue">
        <div class="grid gap-3 md:grid-cols-3">
            @foreach ($entornos as $nombre => $enlace)
                <x-ficha.enlace :href="$enlace">{{ $nombre }}</x-ficha.enlace>
            @endforeach
        </div>
    </x-filament::section>
@endif
