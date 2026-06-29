<x-filament-panels::page>

    <div class="space-y-6">

        <x-filament::section>

            <x-slot name="heading">
                {{ $this->record->nombre }}
            </x-slot>

            <div class="space-y-6">

                <div>

                    <div class="mb-2 flex justify-between text-sm">

                        <span class="text-gray-500 dark:text-gray-400">
                            Progreso general
                        </span>

                        <span class="font-semibold">
                            {{ $this->avanceGeneral }}%
                        </span>

                    </div>

                    <div class="h-3 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">

                        <div class="h-3 rounded-full bg-primary-500 transition-all duration-500"
                            style="width: {{ $this->avanceGeneral }}%">
                        </div>

                    </div>

                    <div class="mt-2 text-sm text-gray-500 dark:text-gray-400">

                        {{ $this->completadas }}
                        de
                        {{ $this->totalTareas }}
                        tareas completadas

                    </div>

                </div>

            </div>

        </x-filament::section>

        <div class="grid gap-4 md:grid-cols-4">

            <x-filament::section>

                <div class="text-3xl font-bold">

                    {{ $this->totalTareas }}

                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400">

                    Tareas

                </div>

            </x-filament::section>

            <x-filament::section>

                <div class="text-3xl font-bold text-gray-700 dark:text-gray-300">

                    {{ $this->pendientes }}

                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400">

                    Pendientes

                </div>

            </x-filament::section>

            <x-filament::section>

                <div class="text-3xl font-bold text-warning-400">

                    {{ $this->enProgreso }}

                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400">

                    En progreso

                </div>

            </x-filament::section>

            <x-filament::section>

                <div class="text-3xl font-bold text-success-400">

                    {{ $this->completadas }}

                </div>

                <div class="text-sm text-gray-500 dark:text-gray-400">

                    Completadas

                </div>

            </x-filament::section>

        </div>

        <x-filament::section>

            <x-slot name="heading">
                Tareas
            </x-slot>

            {{ $this->table }}

        </x-filament::section>

    </div>

</x-filament-panels::page>
