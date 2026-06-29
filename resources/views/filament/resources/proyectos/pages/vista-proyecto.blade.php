<x-filament-panels::page>

    <div class="flex flex-col gap-8">

        @include('filament.resources.proyectos.partials.header')

        @include('filament.resources.proyectos.partials.navigation')

        @if ($tab === 'proyecto')
            @include('filament.resources.proyectos.tabs.proyecto')
        @endif

        @if ($tab === 'arquitectura')
            @include('filament.resources.proyectos.tabs.arquitectura')
        @endif

        @if ($tab === 'desarrollo')
            @include('filament.resources.proyectos.tabs.desarrollo')
        @endif

        @if ($tab === 'database')
            @include('filament.resources.proyectos.tabs.database')
        @endif

        @if ($tab === 'infraestructura')
            @include('filament.resources.proyectos.tabs.infraestructura')
        @endif

        @if ($tab === 'documentacion')
            @include('filament.resources.proyectos.tabs.documentacion')
        @endif

        @if ($tab === 'despliegue')
            @include('filament.resources.proyectos.tabs.despliegue')
        @endif

        @if ($tab === 'roadmap')
            @include('filament.resources.proyectos.tabs.roadmap')
        @endif

        @if ($tab === 'galeria')
            @include('filament.resources.proyectos.tabs.galeria')
        @endif

    </div>

</x-filament-panels::page>
