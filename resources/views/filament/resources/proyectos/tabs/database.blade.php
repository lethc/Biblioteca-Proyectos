@if ($tab === 'database')

    <x-filament::section>

        <x-slot name="heading">
            Base de Datos
        </x-slot>

        @php
            $tieneDatabase = $this->record->database_modelo_url || $this->record->database_docs_url;
        @endphp

        @if ($this->record->databaseTecnologias->count())
            <div class="mb-6">
                <div class="text-sm text-gray-500 mb-2">
                    Tecnologías utilizadas
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($this->record->databaseTecnologias as $tecnologia)
                        <x-tecnologia-badge :tecnologia="$tecnologia" />
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-2">

            {{-- MODELO ER --}}
            <x-filament::section compact>

                <x-slot name="heading">
                    Modelo Entidad Relación
                </x-slot>

                @if ($this->record->database_modelo_url)
                    <a href="{{ $this->record->database_modelo_url }}" target="_blank"
                        class="
                            flex
                            justify-between
                            rounded-lg
                            border
                            border-gray-200 dark:border-gray-800
                            px-3
                            py-2
                            hover:border-primary-500
                        ">
                        <span>🗄️ Modelo ER</span>

                        <span class="text-primary-600 dark:text-primary-400">
                            Abrir
                        </span>
                    </a>
                @else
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
                        No existe modelo ER registrado
                    </div>
                @endif

            </x-filament::section>

            {{-- DOCUMENTACION --}}
            <x-filament::section compact>

                <x-slot name="heading">
                    Documentación
                </x-slot>

                @if ($this->record->database_docs_url)
                    <a href="{{ $this->record->database_docs_url }}" target="_blank"
                        class="
                            flex
                            justify-between
                            rounded-lg
                            border
                            border-gray-200 dark:border-gray-800
                            px-3
                            py-2
                            hover:border-primary-500
                        ">
                        <span>📚 Documentación BD</span>

                        <span class="text-primary-600 dark:text-primary-400">
                            Abrir
                        </span>
                    </a>
                @else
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
                        No existe documentación registrada
                    </div>
                @endif

            </x-filament::section>

        </div>

        @if ($this->record->tipo === 'grupal')
            <div class="mt-6">

                <x-filament::section compact>

                    <x-slot name="heading">
                        Responsable
                    </x-slot>

                    <div class="text-lg">
                        {{ $this->record->databaseResponsable?->name ?? 'Sin asignar' }}
                    </div>

                </x-filament::section>

            </div>
        @endif

        @if (!$tieneDatabase)
            <div
                class="
                    mt-6
                    rounded-xl
                    border-2
                    border-dashed
                    border-gray-300 dark:border-gray-700
                    p-8
                    text-center
                    text-gray-500
                ">
                <div class="text-4xl mb-2">
                    🗄️
                </div>

                <div class="font-medium">
                    Base de datos no documentada
                </div>

                <div class="text-sm mt-2">
                    No existe un modelo ER ni documentación registrada.
                </div>
            </div>
        @endif

    </x-filament::section>

@endif
