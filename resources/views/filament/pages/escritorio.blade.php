<x-filament-panels::page>
    @if ($esAdmin)
        @include('filament.pages.escritorio.por-resolver')
    @else
        @if ($guiaPrimero)
            @livewire(\App\Filament\Widgets\PrimerosPasos::class, key('primeros-pasos'))
        @endif

        {{-- Sin tareas ni nada terminado, la guía ya dice por dónde empezar. --}}
        @if (! $guiaPrimero || $terminadas)
            @include('filament.pages.escritorio.mis-tareas')
        @endif

        @if (! $guiaPrimero && \App\Filament\Widgets\PrimerosPasos::canView())
            @livewire(\App\Filament\Widgets\PrimerosPasos::class, key('primeros-pasos'))
        @endif
    @endif

    @if ($hayProyectos)
        @include('filament.pages.escritorio.proyectos')
    @endif

    @if ($esAdmin)
        {{ $this->content }}

        <p class="pie-de-pagina">En la biblioteca hay <a href="{{ \App\Filament\Resources\Proyectos\ProyectoResource::getUrl('index') }}">{{ trans_choice('{1} 1 proyecto|[0,*] :count proyectos', $totales['proyectos']) }}</a>, <a href="{{ \App\Filament\Resources\Users\UserResource::getUrl('index') }}">{{ trans_choice('{1} 1 practicante|[0,*] :count practicantes', $totales['practicantes']) }}</a> y <a href="{{ \App\Filament\Resources\Grupos\GrupoResource::getUrl('index') }}">{{ trans_choice('{1} 1 grupo|[0,*] :count grupos', $totales['grupos']) }}</a>.</p>
    @elseif ($terminadas)
        <p class="pie-de-pagina">Has terminado <a href="{{ \App\Filament\Pages\Seguimiento::getUrl(['tareas' => 'completado', 'buscar' => auth()->user()->name]) }}">{{ trans_choice('{1} 1 tarea|[2,*] :count tareas', $terminadas) }}</a>{{ $ritmo ? ", {$ritmo}" : '' }}.</p>
    @endif
</x-filament-panels::page>
