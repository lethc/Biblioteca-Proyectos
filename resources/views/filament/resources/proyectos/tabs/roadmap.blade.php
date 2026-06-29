@if ($tab === 'roadmap')
    {{-- ROADMAP --}}
    <x-filament::section>

        <x-slot name="heading">

            Roadmap del proyecto

        </x-slot>

        @if ($this->record->gantt_url)
            <div class="mb-6">
                <div class="rounded-lg border border-gray-800 p-4">

                    <div class="flex items-center justify-between">

                        <div>
                            <div class="font-medium text-white">
                                📊 Gantt Externo
                            </div>

                            <div class="text-sm text-gray-400">
                                Planificación y cronograma del proyecto
                            </div>
                        </div>

                        <a href="{{ $this->record->gantt_url }}" target="_blank"
                            class="text-primary-400 hover:text-primary-300">
                            Abrir →
                        </a>

                    </div>

                </div>
            </div>
        @endif

        @if ($this->record->gantt_url)
            <div class="border-t border-gray-800 my-6"></div>
        @endif

        <div class="mb-6">
            <div class="rounded-lg border border-gray-800 p-4">

                <div class="flex items-center justify-between">

                    <div>
                        <div class="font-medium text-white">
                            📈 Gantt Interno
                        </div>

                        <div class="text-sm text-gray-400">
                            Cronograma generado dentro de Devioz
                        </div>
                    </div>

                    <a href="{{ route('filament.admin.resources.proyectos.gantt', $this->record) }}"
                        class="text-primary-400 hover:text-primary-300">
                        Abrir →
                    </a>

                </div>

            </div>
        </div>

        @include('filament.resources.proyectos.roadmap.roadmap-items')

    </x-filament::section>

@endif
