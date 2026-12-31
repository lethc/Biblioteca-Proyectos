    {{-- BARRA DE NAVEGACIÓN --}}
    <div class="flex flex-wrap gap-2">

        <button wire:click="$set('tab','proyecto')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'proyecto' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            📋 Proyecto
        </button>

        <button wire:click="$set('tab','arquitectura')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'arquitectura' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            🏗️ Arquitectura
        </button>

        <button wire:click="$set('tab','desarrollo')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'desarrollo' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            💻 Desarrollo
        </button>

        <button wire:click="$set('tab','database')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'database' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            🗄️ Base de datos
        </button>

        <button wire:click="$set('tab','infraestructura')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'infraestructura' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            ☁️ Infraestructura
        </button>

        <button wire:click="$set('tab','despliegue')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'despliegue' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            🚀 Despliegue
        </button>

        <button wire:click="$set('tab','documentacion')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'documentacion' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            📚 Documentación
        </button>

        <button wire:click="$set('tab','roadmap')"
            class="px-4 py-2 rounded-lg border
{{ $tab === 'roadmap' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}">
            🛣 Hoja de ruta
        </button>

        <button wire:click="$set('tab','galeria')"
            class="
    px-4 py-2 rounded-lg border
    {{ $tab === 'galeria' ? 'bg-primary-600 text-white' : 'border-gray-300 dark:border-gray-700' }}
">
            🖼️ Galería
        </button>

    </div>
