@if ($tab === 'roadmap')
    {{-- ROADMAP --}}
    <x-filament::section>

        {{-- GANTT EXTERNO --}}
        <div class="mb-6">

            @if ($this->record->gantt_url)
                <div class="rounded-lg border border-gray-800 p-4">

                    <div class="flex items-center justify-between">

                        <div>

                            <div class="font-medium text-white">
                                📊 Gantt
                            </div>

                            <div class="text-sm text-gray-400">
                                Planificación y cronograma del proyecto.
                            </div>

                        </div>

                        <a href="{{ $this->record->gantt_url }}" target="_blank"
                            class="text-primary-400 hover:text-primary-300">
                            Abrir →
                        </a>

                    </div>

                </div>
            @else
                <div class="rounded-lg border border-gray-800 p-6">

                    <div
                        class="
                    mx-auto
                    flex
                    h-32
                    max-w-md
                    flex-col
                    items-center
                    justify-center
                    rounded-lg
                    border
                    border-dashed
                    border-gray-700
                    text-center
                ">

                        <div class="text-3xl mb-2">
                            📊
                        </div>

                        <div class="text-gray-500">
                            Gantt no configurado
                        </div>

                    </div>

                </div>
            @endif

        </div>
    </x-filament::section>

@endif
