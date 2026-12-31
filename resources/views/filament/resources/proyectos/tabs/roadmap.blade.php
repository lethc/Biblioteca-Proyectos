@if ($this->record->roadmapItems()->exists())
    @include('filament.resources.proyectos.partials.linea-de-tiempo', [
        'proyecto' => $this->record,
        'linea' => new \App\Support\LineaDeTiempo($this->record),
    ])
@else
    <x-ficha.vacio icono="heroicon-o-map">Este proyecto todavía no tiene tareas.</x-ficha.vacio>
@endif

<div class="flex flex-wrap gap-3">

    <x-filament::button tag="a" icon="heroicon-m-list-bullet" :href="\App\Filament\Resources\Proyectos\ProyectoResource::getUrl('roadmap', ['record' => $this->record])">
        Ver las tareas
    </x-filament::button>

    <x-filament::button tag="a" color="gray" icon="heroicon-m-chart-bar" :href="\App\Filament\Resources\Proyectos\ProyectoResource::getUrl('gantt', ['record' => $this->record])">
        Ver el Gantt
    </x-filament::button>

    @if ($this->record->gantt_url)
        <x-filament::button tag="a" color="gray" icon="heroicon-m-arrow-top-right-on-square" target="_blank" :href="$this->record->gantt_url">
            Gantt externo
        </x-filament::button>
    @endif

</div>

