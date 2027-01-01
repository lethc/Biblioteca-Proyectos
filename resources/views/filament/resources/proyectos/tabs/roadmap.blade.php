@if ($this->record->roadmapItems()->exists())
    @include('filament.resources.proyectos.partials.linea-de-tiempo', [
        'proyecto' => $this->record,
        'linea' => new \App\Support\LineaDeTiempo($this->record),
    ])
@else
    <x-filament::empty-state icon="heroicon-o-map" icon-color="gray"
        heading="Este proyecto todavía no tiene tareas"
        description="Con sus fechas se dibuja el calendario y se ve el avance del proyecto.">
        @if ($editar || $this->record->gantt_url)
            <x-slot name="footer">
                <div class="flex flex-wrap items-center justify-center gap-3">
                    @if ($editar)
                        {{ $this->crearTareaAction }}
                    @endif
                    @if ($this->record->gantt_url)
                        <x-filament::button tag="a" color="gray" icon="heroicon-m-arrow-top-right-on-square" target="_blank" rel="noopener" :href="$this->record->gantt_url">
                            Gantt externo
                        </x-filament::button>
                    @endif
                </div>
            </x-slot>
        @endif
    </x-filament::empty-state>
@endif
