@if ($tab === 'proyecto')

    @php
        $imagenes = $this->record->imagenes->values();
        $imagenesUrls = $imagenes->map(fn($img) => route('archivos.ver', $img->ruta))->toArray();
    @endphp

    @php
        $imagenPrincipal = $imagenes->first();
    @endphp

    @php
        $youtubeId = null;

        if ($this->record->video_url) {
            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]+)/', $this->record->video_url, $matches);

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
                    <x-filament::section class=" h-full flex flex-col ">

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
                                    max-h-[40rem]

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
                                {!! str($this->record->objetivo)->sanitizeHtml() !!}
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

                @include('filament.resources.proyectos.components.media-modals')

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
                                <img src="{{ route('archivos.ver', $imagenPrincipal->ruta) }}" alt="Imagen principal"
                                    class=" w-full h-56 rounded-xl object-cover cursor-pointer hover:opacity-90 transition "
                                    @click=" currentImage = 0; openImage = true; ">
                            @else
                                <div
                                    class=" h-56 rounded-xl border-2 border-dashed border-gray-700 flex flex-col items-center justify-center text-center text-gray-500 ">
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
                                        <img src="{{ route('archivos.ver', $imagen->ruta) }}"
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
                                            <div class="aspect-video overflow-hidden rounded-xl">
                                                <iframe class="h-full w-full"
                                                    src="https://www.youtube.com/embed/{{ $youtubeId }}"
                                                    allowfullscreen>
                                                </iframe>
                                            </div>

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
                                            <div class="aspect-video overflow-hidden rounded-xl">
                                                <video controls class="h-full w-full object-cover">

                                                    <source src="{{ route('archivos.ver', $this->record->video_local) }}">

                                                </video>
                                            </div>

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
                                                    videoModalUrl = '{{ route('archivos.ver', $this->record->video_local) }}';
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
                                {{ $this->record->estado?->getLabel() }}
                            </div>
                        </div>

                        <div>
                            <div class="text-sm text-gray-500">
                                Categoría
                            </div>

                            <div class="text-1xl">
                                {{ $this->record->categoria?->nombre ?? 'Sin categoría' }}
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

                        {{--
                        <div>
                            <div class="text-sm text-gray-500">
                                Roadmap
                            </div>

                            <div class="text-1xl">
                                {{ $this->record->roadmapItems->count() }}
                                tareas
                            </div>
                        </div>
                        --}}

                    </div>

                </div>

            </x-filament::section>

        </div>

        {{-- <div class="absolute top-5 left-5 text-white z-50" x-text="images[currentImage]"></div> --}}

@endif
