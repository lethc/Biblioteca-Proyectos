@php
    $items = $this->record->roadmapItems;

    $total = $items->count();

    $pendientes = $items->where('estado', 'pendiente')->count();

    $progreso = $items->where('estado', 'en_progreso')->count();

    $completadas = $items->where('estado', 'completado')->count();

    $avance = $total > 0
        ? round($items->avg('progreso'))
        : 0;
@endphp

<x-filament::section>

    <x-slot name="heading">
        📋 Estado del roadmap
    </x-slot>

    <div class="space-y-6">

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">

            <div class="rounded-lg border border-gray-800 p-4">

                <div class="text-2xl font-bold">
                    {{ $total }}
                </div>

                <div class="text-sm text-gray-400">
                    Tareas
                </div>

            </div>

            <div class="rounded-lg border border-gray-800 p-4">

                <div class="text-2xl font-bold text-gray-300">
                    {{ $pendientes }}
                </div>

                <div class="text-sm text-gray-400">
                    Pendientes
                </div>

            </div>

            <div class="rounded-lg border border-gray-800 p-4">

                <div class="text-2xl font-bold text-warning-400">
                    {{ $progreso }}
                </div>

                <div class="text-sm text-gray-400">
                    En progreso
                </div>

            </div>

            <div class="rounded-lg border border-gray-800 p-4">

                <div class="text-2xl font-bold text-success-400">
                    {{ $completadas }}
                </div>

                <div class="text-sm text-gray-400">
                    Completadas
                </div>

            </div>

        </div>

        <div>

            <div class="mb-2 flex justify-between">

                <span class="text-sm text-gray-400">
                    Progreso general
                </span>

                <span class="font-medium">
                    {{ $avance }}%
                </span>

            </div>

            <div
                class="
                    h-2
                    overflow-hidden
                    rounded-full
                    bg-gray-800
                ">

                <div
                    class="
                        h-full
                        rounded-full
                        bg-primary-500
                    "
                    style="width: {{ $avance }}%">
                </div>

            </div>

        </div>

        <div class="pt-2">

            <a
                href="{{ route('filament.admin.resources.proyectos.roadmap', $this->record) }}"
                class="
                    inline-flex
                    items-center
                    gap-2

                    text-primary-400
                    hover:text-primary-300
                "
            >

                📋 Abrir Roadmap completo →

            </a>

        </div>

    </div>

</x-filament::section>
