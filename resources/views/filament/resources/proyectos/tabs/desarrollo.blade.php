@if ($tab === 'desarrollo')
    {{-- DESARROLLO --}}
    <x-filament::section>

        <x-slot name="heading">
            Desarrollo
        </x-slot>

        {{-- Frontend Backend Database --}}
        <div class="grid gap-6 lg:grid-cols-2">

            {{-- FRONTEND --}}
            <x-filament::section compact>

                <x-slot name="heading">
                    Frontend
                </x-slot>

                <div class="space-y-3">

                    @if ($this->record->frontendTecnologias->count())
                        <div>
                            <div class="text-xs text-gray-500 mb-2">
                                Tecnologías
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($this->record->frontendTecnologias as $tecnologia)
                                    <x-tecnologia-badge :tecnologia="$tecnologia" />
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @php
                        $tieneFrontend = $this->record->frontend_repo_url || $this->record->frontend_docs_url;
                    @endphp

                    @if ($this->record->tipo === 'grupal')
                        <div class="flex justify-between">

                            <span class="text-gray-500 dark:text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->frontendResponsable?->name ?? '—' }}
                            </span>

                        </div>
                    @endif

                    @if ($this->record->frontend_repo_url)
                        <a href="{{ $this->record->frontend_repo_url }}" target="_blank"
                            class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                            <span>Repositorio</span>

                            <span class="text-primary-600 dark:text-primary-400">
                                Abrir
                            </span>

                        </a>
                    @endif

                    @if ($this->record->frontend_docs_url)
                        <a href="{{ $this->record->frontend_docs_url }}" target="_blank"
                            class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                            <span>Documentación</span>

                            <span class="text-primary-600 dark:text-primary-400">
                                Abrir
                            </span>

                        </a>
                    @endif

                    @if (!$tieneFrontend)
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
                            Frontend sin documentación registrada
                        </div>
                    @endif
                </div>

            </x-filament::section>

            {{-- BACKEND --}}
            <x-filament::section compact>

                <x-slot name="heading">
                    Backend
                </x-slot>

                <div class="space-y-3">

                    @if ($this->record->backendTecnologias->count())
                        <div>
                            <div class="text-xs text-gray-500 mb-2">
                                Tecnologías
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($this->record->backendTecnologias as $tecnologia)
                                    <x-tecnologia-badge :tecnologia="$tecnologia" />
                                @endforeach
                            </div>

                        </div>
                    @endif

                    @php
                        $tieneBackend = $this->record->backend_repo_url || $this->record->backend_docs_url;
                    @endphp

                    @if ($this->record->tipo === 'grupal')
                        <div class="flex justify-between">

                            <span class="text-gray-500 dark:text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->backendResponsable?->name ?? '—' }}
                            </span>

                        </div>
                    @endif

                    @if ($this->record->backend_repo_url)
                        <a href="{{ $this->record->backend_repo_url }}" target="_blank"
                            class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                            <span>Repositorio</span>

                            <span class="text-primary-600 dark:text-primary-400">
                                Abrir
                            </span>

                        </a>
                    @endif

                    @if ($this->record->backend_docs_url)
                        <a href="{{ $this->record->backend_docs_url }}" target="_blank"
                            class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                            <span>Documentación</span>

                            <span class="text-primary-600 dark:text-primary-400">
                                Abrir
                            </span>

                        </a>
                    @endif

                    @if (!$tieneBackend)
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
                            Backend sin documentación registrada
                        </div>
                    @endif

                </div>

            </x-filament::section>

        </div>

    </x-filament::section>
@endif
