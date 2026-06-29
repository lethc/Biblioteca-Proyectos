<x-filament-panels::page>

    {{-- <div class="-mt-6 mb-6 flex items-center gap-2 text-sm">

        <a href="{{ route('filament.admin.resources.proyectos.index') }}"
            class="text-gray-400 hover:text-white transition">
            ← Volver
        </a>

        <span class="text-gray-600">
            •
        </span>

        <a href="{{ route('filament.admin.resources.proyectos.edit', $this->record) }}"
            class="text-primary-400 hover:text-primary-300 transition">
            ✎ Editar proyecto
        </a>

    </div> --}}

    {{-- <div class="-mt-8 flex flex-col gap-8"> --}}
    <div class="flex flex-col gap-8">

        {{-- HEADER --}}

        <x-filament::section>

            <div class="flex items-start justify-between gap-6">

                <div class="space-y-3">

                    @if ($this->record->descripcion)
                        <div class="text-sm text-gray-500">
                            {{ $this->record->descripcion }}
                        </div>
                    @else
                        <div
                            class="
                            text-sm
                            text-gray-500
                            italic
                        ">
                            Este proyecto todavía no tiene una descripción registrada.
                        </div>
                    @endif

                </div>

                <div class="flex flex-wrap gap-3 pt-2">

                    <x-filament::badge color="primary">
                        👤 {{ $this->record->usuario?->name }}
                    </x-filament::badge>

                    <x-filament::badge color="warning">
                        {{ ucfirst($this->record->estado) }}
                    </x-filament::badge>

                    @if ($this->record->tipo === 'grupal')
                        <x-filament::badge color="success">
                            👥 {{ $this->record->miembros->count() + 1 }}
                        </x-filament::badge>
                    @else
                        <x-filament::badge color="success">
                            👤 Individual
                        </x-filament::badge>
                    @endif

                    <x-filament::badge color="info">
                        📋 {{ $this->record->roadmapItems->count() }}
                    </x-filament::badge>

                </div>

            </div>

        </x-filament::section>

        {{-- BARRA DE NAVEGACIÓN --}}
        <div class="flex flex-wrap gap-2">

            <button wire:click="$set('tab','proyecto')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'proyecto' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                📋 Proyecto
            </button>

            <button wire:click="$set('tab','arquitectura')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'arquitectura' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                🏗️ Arquitectura
            </button>

            <button wire:click="$set('tab','desarrollo')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'desarrollo' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                💻 Desarrollo
            </button>

            <button wire:click="$set('tab','database')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'database' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                🗄️ Database
            </button>

            <button wire:click="$set('tab','infraestructura')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'infraestructura' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                ☁️ Infraestructura
            </button>

            <button wire:click="$set('tab','despliegue')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'despliegue' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                🚀 Despliegue
            </button>

            <button wire:click="$set('tab','documentacion')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'documentacion' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                📚 Documentación
            </button>

            <button wire:click="$set('tab','roadmap')"
                class="px-4 py-2 rounded-lg border
    {{ $tab === 'roadmap' ? 'bg-primary-600 text-white' : 'border-gray-700' }}">
                🛣 Roadmap
            </button>

            <button wire:click="$set('tab','galeria')"
                class="
        px-4 py-2 rounded-lg border
        {{ $tab === 'galeria' ? 'bg-primary-600 text-white' : 'border-gray-700' }}
    ">
                🖼️ Galería
            </button>

        </div>








        {{-- -------------------------------- --}}
    </div>

</x-filament-panels::page>
