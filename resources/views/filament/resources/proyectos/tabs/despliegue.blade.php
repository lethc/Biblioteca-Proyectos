@if ($tab === 'despliegue')
    {{-- DESPLIEGUE --}}
    <x-filament::section>

        <x-slot name="heading">
            Despliegue
        </x-slot>

        {{-- ENTORNOS/DESPLIEGUE --}}
        <x-filament::section compact>

            <x-slot name="heading">
                Entornos
            </x-slot>

            <div class="space-y-3">

                @php
                    $tieneDespliegue =
                        $this->record->deploy_produccion ||
                        $this->record->deploy_desarrollo ||
                        $this->record->deploy_qa;
                @endphp

                {{-- PRODUCCION --}}
                @if ($this->record->deploy_produccion)
                    <a href="{{ $this->record->deploy_produccion }}" target="_blank"
                        class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                        <span>🚀 Producción</span>

                        <span class="text-primary-600 dark:text-primary-400">
                            Abrir
                        </span>

                    </a>
                @endif

                {{-- DESARROLLO --}}
                @if ($this->record->deploy_desarrollo)
                    <a href="{{ $this->record->deploy_desarrollo }}" target="_blank"
                        class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                        <span>🛠 Desarrollo</span>

                        <span class="text-primary-600 dark:text-primary-400">
                            Abrir
                        </span>

                    </a>
                @endif

                {{-- QA (Quality Assurance) --}}
                @if ($this->record->deploy_qa)
                    <a href="{{ $this->record->deploy_qa }}" target="_blank"
                        class="flex justify-between rounded-lg border border-gray-200 dark:border-gray-800 px-3 py-2 hover:border-primary-500">
                        <span>🧪 QA</span>

                        <span class="text-primary-600 dark:text-primary-400">
                            Abrir
                        </span>

                    </a>
                @endif

            </div>

            @if (!$tieneDespliegue)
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
                    🚀 No hay entornos configurados
                </div>
            @endif

        </x-filament::section>

    </x-filament::section>
@endif
