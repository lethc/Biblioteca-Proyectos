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

        @if ($tab === 'proyecto')

            @php
                $imagenes = $this->record->imagenes->values();
                $imagenesUrls = $imagenes->map(fn($img) => asset('storage/' . $img->ruta))->toArray();
            @endphp

            @php
                $imagenPrincipal = $imagenes->first();
            @endphp

            @php
                $youtubeId = null;

                if ($this->record->video_url) {
                    preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/', $this->record->video_url, $matches);

                    $youtubeId = $matches[1] ?? null;
                }
            @endphp

            <div
                x-data='{
                    openImage: false,
                    currentImage: 0,
                    images: @json($imagenesUrls),

                    mediaTab:
                        {{ $this->record->video_local ? "'local'" : ($youtubeId ? "'youtube'" : "'youtube'") }},

                    videoModalOpen: false,
                    videoModalType: "",
                    videoModalUrl: ""

                }'>

                <div class="space-y-6">
                    {{-- <div class="grid gap-6 lg:grid-cols-3"> --}}
                    <div class="grid gap-6 lg:grid-cols-3 items-stretch">

                        {{-- OBJETIVO --}}
                        {{-- <div class="lg:col-span-2"> --}}
                        <div class="lg:col-span-2 h-full">

                            {{-- <x-filament::section> --}}
                            <x-filament::section
                                class="
                                    h-full
                                    flex
                                    flex-col
                                ">

                                <x-slot name="heading">
                                    Objetivo del proyecto
                                </x-slot>

                                {{--
                                <div
                                    class="
                                        prose
                                        prose-invert
                                        max-w-none
                                        prose-headings:text-white
                                        prose-p:text-gray-300
                                        prose-strong:text-white
                                        prose-li:text-gray-300
                                        prose-a:text-primary-400
                                    ">
                                    --}}

                                @if ($this->record->tiene_objetivo)
                                    <div
                                        class="
                                            flex-1
                                            overflow-y-auto
                                            max-h-[42rem]

                                            prose
                                            prose-invert
                                            max-w-none

                                            prose-headings:text-white
                                            prose-p:text-gray-300
                                            prose-strong:text-white
                                            prose-li:text-gray-300
                                            prose-a:text-primary-400

                                            pr-2
                                        ">
                                        {!! $this->record->objetivo !!}
                                    </div>
                                @else
                                    <div
                                        class="
                                            flex-1

                                            flex
                                            flex-col

                                            items-center
                                            justify-center

                                            text-center

                                            text-gray-500

                                            min-h-[300px]
                                        ">

                                        <div class="text-5xl mb-4">
                                            🎯
                                        </div>

                                        <div class="font-medium text-lg">
                                            Sin objetivo definido
                                        </div>

                                        <div class="text-sm mt-2 max-w-md">
                                            El responsable del proyecto todavía no ha documentado
                                            los objetivos o alcances principales.
                                        </div>

                                    </div>
                                @endif

                            </x-filament::section>

                        </div>


                        {{-- PROMOCIÓN --}}
                        <div>
                            <x-filament::section class="!p-0">
                                <div class="space-y-4">
                                    {{-- REPOSITORIO PRINCIPAL --}}

                                    @if ($this->record->repositorio_url)
                                        <a href="{{ $this->record->repositorio_url }}" target="_blank"
                                            class="
                                                block
                                                rounded-xl
                                                border
                                                border-gray-800

                                                p-4

                                                hover:border-primary-500
                                                transition
                                            ">

                                            <div class="text-xs text-gray-500 mb-1">
                                                Repositorio principal
                                            </div>

                                            <div class="flex items-center justify-between">

                                                <div class="font-medium">
                                                    💻 Git Repository
                                                </div>

                                                <div class="text-primary-400">
                                                    Abrir →
                                                </div>

                                            </div>

                                        </a>
                                    @endif

                                    {{-- Banner --}}
                                    @if ($imagenPrincipal)
                                        <img src="{{ asset('storage/' . $imagenPrincipal->ruta) }}"
                                            alt="Imagen principal"
                                            class="
                                                w-full
                                                h-56
                                                rounded-xl
                                                object-cover
                                                cursor-pointer
                                                hover:opacity-90
                                                transition
                                            "
                                            @click="
                                                currentImage = 0;
                                                openImage = true;
                                            ">
                                    @else
                                        <div
                                            class="
                                                h-56
                                                rounded-xl
                                                border-2
                                                border-dashed
                                                border-gray-700
                                                flex
                                                flex-col
                                                items-center
                                                justify-center
                                                text-center
                                                text-gray-500
                                            ">
                                            <div class="text-4xl mb-2">
                                                🖼️
                                            </div>

                                            <div class="font-medium">
                                                Sin imágenes
                                            </div>

                                            <div class="text-sm">
                                                El proyecto no tiene capturas registradas
                                            </div>
                                        </div>
                                    @endif

                                    @if ($imagenes->count() > 1)
                                        <div class="flex gap-2 overflow-x-auto">
                                            @foreach ($imagenes->skip(1) as $index => $imagen)
                                                <img src="{{ asset('storage/' . $imagen->ruta) }}"
                                                    @click="
                                                        currentImage = {{ $index }};
                                                        openImage = true;
                                                    "
                                                    class="
                                                            h-14
                                                            w-20
                                                            rounded-lg
                                                            object-cover
                                                            border
                                                            border-gray-700
                                                            cursor-pointer
                                                            hover:border-primary-500
                                                        ">
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Placeholder para imagenes faltantes --}}
                                    @if ($imagenes->count() <= 1)
                                        <div
                                            class="
                                                rounded-lg
                                                border
                                                border-dashed
                                                border-gray-700
                                                p-3
                                                text-center
                                                text-sm
                                                text-gray-500
                                            ">
                                            No hay más imágenes disponibles
                                        </div>
                                    @endif

                                    {{-- HERE --}}

                                    {{-- TABS MULTIMEDIA --}}

                                    <div class="rounded-xl border border-gray-800 overflow-hidden">

                                        {{-- Cabecera tabs --}}
                                        <div class="flex border-b border-gray-800">

                                            <button class="flex-1 px-3 py-2 text-sm"
                                                :class="mediaTab === 'youtube'
                                                    ?
                                                    'bg-primary-600 text-white' :
                                                    'text-gray-400'"
                                                @click="mediaTab = 'youtube'">
                                                📺 YouTube
                                            </button>

                                            <button class="flex-1 px-3 py-2 text-sm"
                                                :class="mediaTab === 'local'
                                                    ?
                                                    'bg-primary-600 text-white' :
                                                    'text-gray-400'"
                                                @click="mediaTab = 'local'">
                                                🎬 Video Local
                                            </button>

                                        </div>

                                        {{-- CONTENIDO --}}
                                        <div class="p-3">

                                            {{-- YOUTUBE --}}
                                            <div x-show="mediaTab === 'youtube'">

                                                @if ($youtubeId)
                                                    <iframe class="aspect-video w-full rounded-xl"
                                                        src="https://www.youtube.com/embed/{{ $youtubeId }}"
                                                        allowfullscreen>
                                                    </iframe>

                                                    <button
                                                        class="
                                                            mt-3
                                                            w-full
                                                            rounded-lg
                                                            border
                                                            border-gray-700
                                                            py-2
                                                            hover:border-primary-500
                                                        "
                                                        @click="
                                                            videoModalType = 'youtube';
                                                            videoModalUrl = 'https://www.youtube.com/embed/{{ $youtubeId }}';
                                                            videoModalOpen = true;
                                                        ">
                                                        🔍 Ver en grande
                                                    </button>
                                                @else
                                                    <div
                                                        class="
                                                            aspect-video

                                                            rounded-xl
                                                            border-2
                                                            border-dashed
                                                            border-gray-700

                                                            flex
                                                            flex-col
                                                            items-center
                                                            justify-center

                                                            text-center
                                                            text-gray-500
                                                        ">
                                                        <div class="text-4xl mb-2">
                                                            📺
                                                        </div>

                                                        <div class="font-medium">
                                                            Sin video de YouTube
                                                        </div>

                                                        <div class="text-sm mt-1">
                                                            No existe un enlace registrado.
                                                        </div>
                                                    </div>
                                                @endif

                                            </div>

                                            {{-- LOCAL --}}
                                            <div x-show="mediaTab === 'local'">

                                                @if ($this->record->video_local)
                                                    <video controls class="w-full rounded-xl">
                                                        <source
                                                            src="{{ asset('storage/' . $this->record->video_local) }}">
                                                    </video>

                                                    <button
                                                        class="
                                                            mt-3
                                                            w-full
                                                            rounded-lg
                                                            border
                                                            border-gray-700
                                                            py-2
                                                            hover:border-primary-500
                                                        "
                                                        @click="
                                                            videoModalType = 'local';
                                                            videoModalUrl = '{{ asset('storage/' . $this->record->video_local) }}';
                                                            videoModalOpen = true;
                                                        ">
                                                        🔍 Ver en grande
                                                    </button>
                                                @else
                                                    <div
                                                        class="
                                                            aspect-video

                                                            rounded-xl
                                                            border-2
                                                            border-dashed
                                                            border-gray-700

                                                            flex
                                                            flex-col
                                                            items-center
                                                            justify-center

                                                            text-center
                                                            text-gray-500
                                                        ">
                                                        <div class="text-4xl mb-2">
                                                            🎬
                                                        </div>

                                                        <div class="font-medium">
                                                            Sin video local
                                                        </div>

                                                        <div class="text-sm mt-1">
                                                            No existe un archivo multimedia cargado.
                                                        </div>
                                                    </div>
                                                @endif

                                            </div>

                                        </div>

                                    </div>

                                </div>
                            </x-filament::section>
                        </div>
                    </div>

                    {{-- FICHA TÉCNICA --}}
                    <x-filament::section>

                        <x-slot name="heading">
                            Información
                        </x-slot>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">

                            <div class="space-y-4">

                                <div>
                                    <div class="text-sm text-gray-500">
                                        Responsable
                                    </div>

                                    <div class="text-1xl font-semibold">
                                        {{ $this->record->usuario?->name }}
                                    </div>
                                </div>

                                <div>
                                    <div class="text-sm text-gray-500">
                                        Estado
                                    </div>

                                    <div class="text-1xl">
                                        {{ ucfirst($this->record->estado) }}
                                    </div>
                                </div>

                                <div>
                                    <div class="text-sm text-gray-500">
                                        Modalidad
                                    </div>

                                    <div class="text-1xl">
                                        {{ ucfirst($this->record->tipo) }}
                                    </div>
                                </div>

                                <div>
                                    <div class="text-sm text-gray-500">
                                        Inicio
                                    </div>

                                    <div class="text-1xl">
                                        {{ $this->record->fecha_inicio?->format('d/m/Y') ?? '—' }}
                                    </div>
                                </div>

                                <div>
                                    <div class="text-sm text-gray-500">
                                        Fin
                                    </div>

                                    <div class="text-1xl">
                                        {{ $this->record->fecha_fin?->format('d/m/Y') ?? '—' }}
                                    </div>
                                </div>

                            </div>

                            <div class="space-y-4">

                                @if ($this->record->tipo === 'grupal')

                                    <div>
                                        <div class="text-sm text-gray-500">
                                            Equipo
                                        </div>

                                        <div class="flex flex-wrap gap-2 mt-2">

                                            <x-filament::badge color="primary">
                                                👑 {{ $this->record->usuario?->name }}
                                            </x-filament::badge>

                                            @foreach ($this->record->miembros as $miembro)
                                                <x-filament::badge color="success">
                                                    👤 {{ $miembro->name }}
                                                </x-filament::badge>
                                            @endforeach

                                        </div>
                                    </div>
                                @else
                                    <div>
                                        <div class="text-sm text-gray-500">
                                            Practicante asignado
                                        </div>

                                        <div class="mt-2">

                                            <x-filament::badge color="success">
                                                👤 {{ $this->record->usuario?->name }}
                                            </x-filament::badge>

                                        </div>
                                    </div>

                                @endif
                                @php
                                    $tecnologiasProyecto = collect()
                                        ->merge($this->record->frontendTecnologias)
                                        ->merge($this->record->backendTecnologias)
                                        ->merge($this->record->databaseTecnologias)
                                        ->merge($this->record->infraestructuraTecnologias)
                                        ->unique('id')
                                        ->values();
                                @endphp
                                <div>
                                    <div class="text-sm text-gray-500 mb-3">
                                        Tecnologías
                                    </div>
                                    <div class="space-y-4">
                                        {{-- Frontend --}}
                                        @if ($this->record->frontendTecnologias->count())
                                            <div>
                                                <div class="text-xs text-gray-400 mb-2">
                                                    💻 Frontend
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($this->record->frontendTecnologias as $tecnologia)
                                                        <x-tecnologia-mini-badge :tecnologia="$tecnologia" />
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        {{-- Backend --}}
                                        @if ($this->record->backendTecnologias->count())
                                            <div>
                                                <div class="text-xs text-gray-400 mb-2">
                                                    ⚙️ Backend
                                                </div>
                                                <div class="flex flex-wrap gap-2">

                                                    @foreach ($this->record->backendTecnologias as $tecnologia)
                                                        <x-tecnologia-mini-badge :tecnologia="$tecnologia" />
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        {{-- Database --}}
                                        @if ($this->record->databaseTecnologias->count())
                                            <div>
                                                <div class="text-xs text-gray-400 mb-2">
                                                    🗄️ Database
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($this->record->databaseTecnologias as $tecnologia)
                                                        <x-tecnologia-mini-badge :tecnologia="$tecnologia" />
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        {{-- Infraestructura --}}
                                        @if ($this->record->infraestructuraTecnologias->count())
                                            <div>
                                                <div class="text-xs text-gray-400 mb-2">
                                                    ☁️ Infraestructura
                                                </div>
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($this->record->infraestructuraTecnologias as $tecnologia)
                                                        <x-tecnologia-mini-badge :tecnologia="$tecnologia" />
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif
                                    </div>

                                </div>

                                <div>
                                    <div class="text-sm text-gray-500">
                                        Roadmap
                                    </div>

                                    <div class="text-1xl">
                                        {{ $this->record->roadmapItems->count() }}
                                        tareas
                                    </div>
                                </div>

                            </div>

                        </div>

                    </x-filament::section>

                </div>

                {{-- <div class="absolute top-5 left-5 text-white z-50" x-text="images[currentImage]"></div> --}}

                {{-- MODAL IMAGEN --}}

                <div x-show="openImage" x-transition x-cloak
                    class="
                        fixed
                        inset-0
                        z-50
                        flex
                        items-center
                        justify-center
                        bg-black/90
                        backdrop-blur-md
                    "
                    @keydown.escape.window="openImage = false"
                    @keydown.arrow-right.window="
                        currentImage =
                        (currentImage + 1) %
                        {{ count($imagenesUrls) }}
                    "
                    @keydown.arrow-left.window="
                        currentImage =
                        (currentImage - 1 + {{ count($imagenesUrls) }})
                        %
                        {{ count($imagenesUrls) }}
                    ">

                    {{-- Fondo --}}
                    <div class="absolute inset-0" @click="openImage = false"></div>

                    {{-- Botón cerrar --}}
                    <button @click="openImage = false"
                        class="
                            absolute
                            top-6
                            right-6
                            z-20

                            text-white
                            text-5xl

                            hover:text-primary-400

                            transition
                        ">
                        ×
                    </button>


                    {{-- Flecha izquierda --}}
                    <button
                        class="
                            absolute
                            left-6
                            text-5xl
                            text-white
                            z-10
                        "
                        @click="
                            currentImage =
                            (currentImage - 1 + {{ count($imagenesUrls) }})
                            %
                            {{ count($imagenesUrls) }}
                        ">
                        ←
                    </button>

                    {{-- Imagen --}}
                    <img :src="images[currentImage]"
                        class="
                            max-h-[85vh]
                            max-w-[85vw]
                            rounded-2xl
                            shadow-2xl
                            relative
                            z-10
                        "
                        @click.stop>

                    {{-- Flecha derecha --}}
                    <button
                        class="
                            absolute
                            right-6
                            text-5xl
                            text-white
                            z-10
                        "
                        @click="
                            currentImage =
                            (currentImage + 1)
                            %
                            {{ count($imagenesUrls) }}
                        ">
                        →
                    </button>

                </div>

                {{-- MODAL VIDEO --}}

                <div x-show="videoModalOpen" x-transition x-cloak
                    class="
                        fixed
                        inset-0
                        z-[9999]

                        bg-black/95

                        flex
                        items-center
                        justify-center

                        p-6
                    ">
                    <div class="absolute inset-0" @click="videoModalOpen = false">
                    </div>
                    <button @click="videoModalOpen = false"
                        class="
                            absolute
                            top-6
                            right-8

                            text-white
                            text-5xl

                            z-20
                        ">
                        ×
                    </button>
                    <div
                        class="
                        relative
                        z-10

                        w-full
                        max-w-6xl
                    ">

                        <template x-if="videoModalType === 'youtube'">

                            <iframe :src="videoModalUrl"
                                class="
                                    w-full
                                    aspect-video
                                    rounded-2xl
                                "
                                allowfullscreen></iframe>

                        </template>

                        <template x-if="videoModalType === 'local'">

                            <video :src="videoModalUrl" controls autoplay
                                class="
                                    w-full
                                    max-h-[90vh]
                                    rounded-2xl
                                "></video>

                        </template>

                    </div>

                </div>

        @endif

        @if ($tab === 'arquitectura')
            {{-- ARQUITECTURA --}}
            <x-filament::section>

                <x-slot name="heading">
                    Arquitectura
                </x-slot>

                {{-- DIAGRAMA --}}
                @if ($this->record->arquitectura_url)
                    <a href="{{ $this->record->arquitectura_url }}" target="_blank"
                        class="
                    flex
                    items-center
                    justify-between

                    rounded-xl
                    border
                    border-gray-800

                    p-4

                    hover:border-primary-500
                    transition
                ">
                        <span>
                            🏗️ Diagrama de arquitectura
                        </span>

                        <span class="text-primary-400">
                            Abrir →
                        </span>

                    </a>
                @endif

                {{-- DOCUMENTO --}}
                @if ($this->record->arquitectura_archivo)
                    <div
                        class="
                            mt-4

                            flex
                            items-center
                            justify-between

                            rounded-xl
                            border
                            border-gray-800

                            p-4
                        ">
                        <span>
                            📄 Documento de arquitectura
                        </span>

                        <span class="text-gray-400">
                            Disponible
                        </span>

                    </div>
                @endif

                {{-- DESCRIPCIÓN --}}
                @if ($this->record->tiene_arquitectura)
                    <div
                        class="
                    mt-6

                    prose
                    prose-invert
                    max-w-none
                ">
                        {!! $this->record->arquitectura_descripcion !!}
                    </div>
                @else
                    <div
                        class="
                            mt-6

                            rounded-xl
                            border-2
                            border-dashed
                            border-gray-700

                            p-10

                            text-center
                            text-gray-500
                        ">
                        <div class="text-5xl mb-3">
                            🏗️
                        </div>

                        <div class="font-medium text-lg">
                            Arquitectura no documentada
                        </div>

                        <div class="text-sm mt-2">
                            No existe documentación de arquitectura registrada.
                        </div>

                    </div>
                @endif

            </x-filament::section>

        @endif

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

                                    <span class="text-gray-400">
                                        Responsable
                                    </span>

                                    <span>
                                        {{ $this->record->frontendResponsable?->name ?? '—' }}
                                    </span>

                                </div>
                            @endif

                            @if ($this->record->frontend_repo_url)
                                <a href="{{ $this->record->frontend_repo_url }}" target="_blank"
                                    class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                    <span>Repositorio</span>

                                    <span class="text-primary-400">
                                        Abrir
                                    </span>

                                </a>
                            @endif

                            @if ($this->record->frontend_docs_url)
                                <a href="{{ $this->record->frontend_docs_url }}" target="_blank"
                                    class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                    <span>Documentación</span>

                                    <span class="text-primary-400">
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
                                    border-gray-700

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

                                    <span class="text-gray-400">
                                        Responsable
                                    </span>

                                    <span>
                                        {{ $this->record->backendResponsable?->name ?? '—' }}
                                    </span>

                                </div>
                            @endif

                            @if ($this->record->backend_repo_url)
                                <a href="{{ $this->record->backend_repo_url }}" target="_blank"
                                    class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                    <span>Repositorio</span>

                                    <span class="text-primary-400">
                                        Abrir
                                    </span>

                                </a>
                            @endif

                            @if ($this->record->backend_docs_url)
                                <a href="{{ $this->record->backend_docs_url }}" target="_blank"
                                    class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                    <span>Documentación</span>

                                    <span class="text-primary-400">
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
                                        border-gray-700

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
                                    border-gray-800
                                    px-3
                                    py-2
                                    hover:border-primary-500
                                ">
                                <span>🗄️ Modelo ER</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>
                            </a>
                        @else
                            <div
                                class="
                            rounded-lg
                            border-2
                            border-dashed
                            border-gray-700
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
                                    border-gray-800
                                    px-3
                                    py-2
                                    hover:border-primary-500
                                ">
                                <span>📚 Documentación BD</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>
                            </a>
                        @else
                            <div
                                class="
                                    rounded-lg
                                    border-2
                                    border-dashed
                                    border-gray-700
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
                            border-gray-700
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

                                    <span class="text-gray-400">
                                        Responsable
                                    </span>

                                    <span>
                                        {{ $this->record->infraestructuraResponsable?->name ?? '—' }}
                                    </span>

                                </div>
                            @endif

                            @if ($this->record->infra_repo_url)
                                <a href="{{ $this->record->infra_repo_url }}" target="_blank"
                                    class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                    <span>Repositorio</span>

                                    <span class="text-primary-400">
                                        Abrir
                                    </span>

                                </a>
                            @endif

                            @if ($this->record->infra_docs_url)
                                <a href="{{ $this->record->infra_docs_url }}" target="_blank"
                                    class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                    <span>Documentación</span>

                                    <span class="text-primary-400">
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
                                    border-gray-700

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

        @if ($tab === 'documentacion')
            {{-- DOCUMENTACIÓN --}}
            <x-filament::section>

                <x-slot name="heading">
                    📚 Documentación
                </x-slot>

                <div class="grid gap-6 md:grid-cols-3">

                    {{-- Wiki --}}
                    <div class="rounded-xl border border-gray-800">

                        <div class="border-b border-gray-800 p-4 font-semibold ">
                            Wiki
                        </div>

                        <div class="p-6">

                            @if ($this->record->wiki_url)
                                <a href="{{ $this->record->wiki_url }}" target="_blank"
                                    class="text-primary-400 hover:underline">
                                    Abrir Wiki →
                                </a>
                            @else
                                <div
                                    class="
                                rounded-lg
                                border-2
                                border-dashed
                                border-gray-700
                                p-6
                                text-center
                                text-gray-500
                            ">
                                    📖

                                    <div class="mt-2">
                                        Wiki no registrada
                                    </div>

                                </div>
                            @endif

                        </div>

                    </div>
                    <div class="rounded-xl border border-gray-800">

                        <div class="border-b border-gray-800 p-4 font-semibold">
                            Manual Técnico
                        </div>

                        <div class="p-6">

                            @if ($this->record->manual_tecnico)
                                <a href="{{ asset('storage/' . $this->record->manual_tecnico) }}" target="_blank"
                                    class="text-primary-400 hover:underline">
                                    Descargar →
                                </a>
                            @else
                                <div
                                    class="
                                rounded-lg
                                border-2
                                border-dashed
                                border-gray-700
                                p-6
                                text-center
                                text-gray-500
                            ">
                                    🛠️

                                    <div class="mt-2">
                                        Manual técnico no disponible
                                    </div>

                                </div>
                            @endif

                        </div>

                    </div>
                    <div class="rounded-xl border border-gray-800">

                        <div class="border-b border-gray-800 p-4 font-semibold">
                            Manual Usuario
                        </div>

                        <div class="p-6">

                            @if ($this->record->manual_usuario)
                                <a href="{{ asset('storage/' . $this->record->manual_usuario) }}" target="_blank"
                                    class="text-primary-400 hover:underline">
                                    Descargar →
                                </a>
                            @else
                                <div
                                    class="
                                rounded-lg
                                border-2
                                border-dashed
                                border-gray-700
                                p-6
                                text-center
                                text-gray-500
                            ">
                                    👤

                                    <div class="mt-2">
                                        Manual de usuario no disponible
                                    </div>

                                </div>
                            @endif

                        </div>

                    </div>
                </div>

            </x-filament::section>

        @endif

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
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                <span>🚀 Producción</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        {{-- DESARROLLO --}}
                        @if ($this->record->deploy_desarrollo)
                            <a href="{{ $this->record->deploy_desarrollo }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                <span>🛠 Desarrollo</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        {{-- QA (Quality Assurance) --}}
                        @if ($this->record->deploy_qa)
                            <a href="{{ $this->record->deploy_qa }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500">
                                <span>🧪 QA</span>

                                <span class="text-primary-400">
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
                                    border-gray-700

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

        {{-- -------------------------------- --}}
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

                <div class="space-y-5 pt-2">

                    @forelse($this->record->roadmapItems as $item)
                        <div class="rounded-xl border border-gray-800 p-5">

                            <div class="mb-4 flex items-center justify-between">

                                <div>

                                    <h3 class="text-lg font-semibold">

                                        {{ $item->titulo }}

                                    </h3>

                                    <div class="mt-2 flex flex-wrap gap-2">

                                        <x-filament::badge color="primary">
                                            👤 {{ $item->responsable?->name ?? 'Sin asignar' }}
                                        </x-filament::badge>

                                        <x-filament::badge :color="match ($item->prioridad) {
                                            'alta' => 'danger',
                                            'media' => 'warning',
                                            'baja' => 'success',
                                            default => 'gray',
                                        }">
                                            {{ ucfirst($item->prioridad) }}
                                        </x-filament::badge>

                                    </div>

                                    <p class="mt-1 text-sm text-gray-500">

                                        {{ str_replace('_', ' ', $item->estado) }}

                                    </p>

                                </div>

                                <div class="text-sm font-medium text-gray-400">

                                    {{ $item->progreso }}%

                                </div>

                            </div>

                            <div class="h-3 w-full overflow-hidden rounded-full bg-gray-800">

                                <div class="h-3 rounded-full bg-primary-500 transition-all duration-500"
                                    style="width: {{ $item->progreso }}%"></div>

                            </div>

                        </div>

                    @empty

                        <div class="text-sm text-gray-500">

                            No hay roadmap items registrados.

                        </div>
                    @endforelse

                </div>

            </x-filament::section>
        @endif


        @if ($tab === 'galeria')
            @php

                $youtubeId = null;

                if ($this->record->video_url) {
                    preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/', $this->record->video_url, $matches);

                    $youtubeId = $matches[1] ?? null;
                }

            @endphp
            {{-- GALERIA --}}
            <x-filament::section>

                <x-slot name="heading">
                    🖼️ Galería Multimedia
                </x-slot>

                <div class="grid gap-6 lg:grid-cols-3">
                    <div class="rounded-xl border border-gray-800 p-6">

                        <div class="text-sm text-gray-400 mb-2">
                            Repositorio principal
                        </div>

                        @if ($this->record->repositorio_url)
                            <a href="{{ $this->record->repositorio_url }}" target="_blank"
                                class="text-primary-400 hover:underline">
                                💻 Abrir repositorio →
                            </a>
                        @else
                            <div class="text-gray-500">
                                No existe repositorio registrado.
                            </div>
                        @endif

                    </div>
                    <div class="lg:col-span-2">

                        <div
                            class="
                                rounded-xl
                                border
                                border-gray-800
                                overflow-hidden
                            ">
                            @if ($this->record->imagenes->count())
                                <img src="{{ asset('storage/' . $this->record->imagenes->first()->ruta) }}"
                                    class="w-full h-[400px] object-cover">
                            @else
                                <div
                                    class="
                                        h-[400px]
                                        flex
                                        items-center
                                        justify-center
                                        text-center
                                        text-gray-500
                                    ">
                                    <div>

                                        <div class="text-6xl mb-4">
                                            🖼️
                                        </div>

                                        <div class="text-xl">
                                            Sin imágenes registradas
                                        </div>

                                    </div>
                                </div>
                            @endif

                        </div>

                    </div>

                    @if ($this->record->imagenes->count() > 1)
                        <div class="mt-8">
                            <div class="grid gap-4 md:grid-cols-4">
                                @foreach ($this->record->imagenes as $imagen)
                                    <img src="{{ asset('storage/' . $imagen->ruta) }}"
                                        class="
                                            rounded-lg
                                            border
                                            border-gray-800
                                            h-32
                                            w-full
                                            object-cover
                                        ">
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="rounded-xl border border-gray-800 p-6">

                        <h3 class="font-semibold mb-4">
                            📺 YouTube
                        </h3>

                        @if ($youtubeId)
                            <iframe class="aspect-video w-full rounded-xl"
                                src="https://www.youtube.com/embed/{{ $youtubeId }}" allowfullscreen></iframe>
                        @else
                            <div
                                class="
                                    aspect-video
                                    rounded-xl
                                    border-2
                                    border-dashed
                                    border-gray-700

                                    flex
                                    items-center
                                    justify-center

                                    text-center
                                    text-gray-500
                                ">
                                No existe video de YouTube.
                            </div>
                        @endif

                    </div>
                    <div class="rounded-xl border border-gray-800 p-6">

                        <h3 class="font-semibold mb-4">
                            🎬 Video Local
                        </h3>

                        @if ($this->record->video_local)
                            <video controls
                                class="
                                    w-full
                                    rounded-xl
                                ">
                                <source src="{{ asset('storage/' . $this->record->video_local) }}">
                            </video>
                        @else
                            <div
                                class="
                                    aspect-video
                                    rounded-xl
                                    border-2
                                    border-dashed
                                    border-gray-700

                                    flex
                                    items-center
                                    justify-center

                                    text-center
                                    text-gray-500
                                ">
                                No existe video local.
                            </div>
                        @endif

                    </div>
                </div>

            </x-filament::section>

        @endif

    </div>

</x-filament-panels::page>
