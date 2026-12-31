@if ($tab === 'infraestructura')
    {{-- INFRAESTRUCTURA --}}
    <x-filament::section>

        <x-slot name="heading">
            Infraestructura
        </x-slot>

        @if ($this->record->infraestructuraTecnologias->count())
            <div class="mb-6">
                <div class="text-sm text-gray-500 mb-2">
                    Tecnologías utilizadas
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->record->infraestructuraTecnologias as $tecnologia)
                        <x-tecnologia-badge :tecnologia="$tecnologia" />
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid gap-6">

            {{-- INFRAESTRUCTURA --}}
            <x-filament::section compact>

                <x-slot name="heading">
                    Infraestructura
                </x-slot>

                <div class="space-y-3">
                    @php
                        $tieneInfraestructura = $this->record->infra_repo_url || $this->record->infra_docs_url;
                    @endphp

                    @if ($this->record->tipo === 'grupal')
                        <div class="flex justify-between">

                            <span class="text-gray-500 dark:text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->infraestructuraResponsable?->name ?? '—' }}
                            </span>

                        </div>
                    @endif

                    @if ($this->record->infra_repo_url)
                        <a href="{{ $this->record->infra_repo_url }}" target="_blank"
                            class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                            <span>Repositorio</span>

                            <span class="text-primary-600 dark:text-primary-400">
                                Abrir
                            </span>

                        </a>
                    @endif

                    @if ($this->record->infra_docs_url)
                        <a href="{{ $this->record->infra_docs_url }}" target="_blank"
                            class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                            <span>Documentación</span>

                            <span class="text-primary-600 dark:text-primary-400">
                                Abrir
                            </span>

                        </a>
                    @endif

                    @if (!$tieneInfraestructura)
                        <div
                            class="
                            rounded-lg
                            border-2
                            border-dashed
                            border-gray-300 dark:border-gray-700

                            p-6

                            text-center
                            text-gray-500
                        ">
                            ☁️ Infraestructura sin documentación registrada
                        </div>
                    @endif

                </div>

            </x-filament::section>

        </div>

    </x-filament::section>

@endif
