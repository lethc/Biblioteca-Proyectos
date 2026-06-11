<x-filament-panels::page>

    <div class="flex flex-col gap-8">

        {{-- HEADER --}}

        <x-filament::section>

            <div class="flex items-start justify-between gap-6">

                <div class="space-y-3">

                    <h1 class="text-4xl font-bold tracking-tight">

                        {{ $this->record->nombre }}

                    </h1>

                    <p class="max-w-3xl text-base text-gray-400">

                        {{ $this->record->descripcion }}

                    </p>

                </div>

                <div class="flex flex-wrap gap-3 pt-2">

                    <x-filament::badge color="primary">
                        👤 {{ $this->record->usuario?->name }}
                    </x-filament::badge>

                    <x-filament::badge color="warning">
                        {{ ucfirst($this->record->estado) }}
                    </x-filament::badge>

                    <x-filament::badge color="success">
                        👥 {{ $this->record->miembros->count() + 1 }}
                    </x-filament::badge>

                    <x-filament::badge color="info">
                        📋 {{ $this->record->roadmapItems->count() }}
                    </x-filament::badge>

                </div>

            </div>

        </x-filament::section>

        <div class="grid gap-6 lg:grid-cols-3">

            {{-- OBJETIVO --}}

            <div class="lg:col-span-2">

                <x-filament::section>

                    <x-slot name="heading">
                        Objetivo del proyecto
                    </x-slot>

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

                        {!! $this->record->objetivo !!}

                    </div>

                </x-filament::section>

            </div>

            {{-- FICHA TÉCNICA --}}

            <x-filament::section>

                <x-slot name="heading">
                    Información
                </x-slot>

                <div class="space-y-4">

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-400">
                            Responsable
                        </span>

                        <span class="font-medium">
                            {{ $this->record->usuario?->name ?? 'Sin asignar' }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-400">
                            Estado
                        </span>

                        <span class="font-medium">
                            {{ ucfirst(str_replace('_', ' ', $this->record->estado)) }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-400">
                            Equipo
                        </span>

                        <span class="font-medium">
                            {{ $this->record->miembros->count() + 1 }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-400">
                            Inicio
                        </span>

                        <span class="font-medium">
                            {{ $this->record->fecha_inicio ?? '—' }}
                        </span>
                    </div>

                    <div class="flex justify-between gap-4">
                        <span class="text-gray-400">
                            Fin
                        </span>

                        <span class="font-medium">
                            {{ $this->record->fecha_fin ?? '—' }}
                        </span>
                    </div>

                    @if ($this->record->repositorio_url)
                        <div class="flex justify-between gap-4">

                            <span class="text-gray-400">
                                Repositorio
                            </span>

                            <a href="{{ $this->record->repositorio_url }}" target="_blank" class="text-primary-400">
                                Github
                            </a>

                        </div>
                    @endif

                </div>

            </x-filament::section>

        </div>


        <div class="grid gap-6 lg:grid-cols-3">

            {{-- EQUIPO --}}

            <x-filament::section compact>

                <x-slot name="heading">
                    Equipo
                </x-slot>

                <div class="flex flex-wrap gap-3">

                    <x-filament::badge color="success" size="lg">
                        👑 {{ $this->record->usuario->name }}
                    </x-filament::badge>

                    @foreach ($this->record->miembros as $miembro)
                        <x-filament::badge color="primary" size="lg">
                            👤 {{ $miembro->name }}
                        </x-filament::badge>
                    @endforeach

                </div>

            </x-filament::section>

            {{-- TECNOLOGÍAS --}}

            <x-filament::section compact>

                <x-slot name="heading">
                    Tecnologías
                </x-slot>

                <div class="flex flex-wrap gap-3">

                    @foreach ($this->record->tecnologias as $tecnologia)
                        {{-- <x-filament::badge color="info" size="lg" > --}}
                        <x-filament::badge color="gray" size="lg">
                            {{ $tecnologia->nombre }}
                        </x-filament::badge>
                    @endforeach

                </div>

            </x-filament::section>

            {{-- RECURSOS --}}

            <x-filament::section compact>

                <x-slot name="heading">
                    Recursos
                </x-slot>

                <div class="space-y-3">

                    @if ($this->record->repositorio_url)
                        <a href="{{ $this->record->repositorio_url }}" target="_blank"
                            class="flex items-center justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500 transition">
                            <span>🐙 Repositorio</span>

                            <span class="text-primary-400">
                                Abrir
                            </span>
                        </a>
                    @endif

                    @if ($this->record->gantt_url)
                        <a href="{{ $this->record->gantt_url }}" target="_blank"
                            class="flex items-center justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500 transition">
                            <span>📋 Gantt</span>

                            <span class="text-primary-400">
                                Abrir
                            </span>
                        </a>
                    @endif

                    @if ($this->record->wiki_url)
                        <a href="{{ $this->record->wiki_url }}" target="_blank"
                            class="flex items-center justify-between rounded-lg border border-gray-800 px-3 py-2 hover:border-primary-500 transition">
                            <span>📚 Wiki</span>

                            <span class="text-primary-400">
                                Abrir
                            </span>
                        </a>
                    @endif

                    @if ($this->record->manual_tecnico)
                        <div class="flex items-center justify-between rounded-lg border border-gray-800 px-3 py-2">
                            <span>🛠 Manual Técnico</span>

                            <span class="text-gray-400">
                                Disponible
                            </span>
                        </div>
                    @endif

                    @if ($this->record->manual_usuario)
                        <div class="flex items-center justify-between rounded-lg border border-gray-800 px-3 py-2">
                            <span>👤 Manual Usuario</span>

                            <span class="text-gray-400">
                                Disponible
                            </span>
                        </div>
                    @endif

                </div>

            </x-filament::section>

        </div>

        {{-- ARQUITECTURA --}}
        <x-filament::section>

            <x-slot name="heading">
                Arquitectura
            </x-slot>

            <div class="space-y-3">

                @if ($this->record->arquitectura_url)
                    <a href="{{ $this->record->arquitectura_url }}" target="_blank"
                        class="flex items-center justify-between rounded-lg border border-gray-800 px-4 py-3 hover:border-primary-500 transition">
                        <span>
                            🏗️ Diagrama de arquitectura
                        </span>

                        <span class="text-primary-400">
                            Abrir
                        </span>

                    </a>
                @endif

                @if ($this->record->arquitectura_archivo)
                    <div class="flex items-center justify-between rounded-lg border border-gray-800 px-4 py-3">
                        <span>
                            📄 Documento de arquitectura
                        </span>

                        <span class="text-gray-400">
                            Disponible
                        </span>

                    </div>
                @endif

            </div>

            @if ($this->record->arquitectura_descripcion)
                <div
                    class="
                            mt-6
                            prose
                            prose-invert
                            max-w-none
                        ">

                    {!! $this->record->arquitectura_descripcion !!}

                </div>
            @endif
        </x-filament::section>

        <x-filament::section>

            <x-slot name="heading">
                Desarrollo
            </x-slot>

            <div class="grid gap-6 lg:grid-cols-3">

                {{-- FRONTEND --}}
                <x-filament::section compact>

                    <x-slot name="heading">
                        Frontend
                    </x-slot>

                    <div class="space-y-3">

                        <div class="flex justify-between">

                            <span class="text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->frontendResponsable?->name ?? '—' }}
                            </span>

                        </div>

                        @if ($this->record->frontend_repo_url)
                            <a href="{{ $this->record->frontend_repo_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Repositorio</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        @if ($this->record->frontend_docs_url)
                            <a href="{{ $this->record->frontend_docs_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Documentación</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                    </div>

                </x-filament::section>

                {{-- BACKEND --}}
                <x-filament::section compact>

                    <x-slot name="heading">
                        Backend
                    </x-slot>

                    <div class="space-y-3">

                        <div class="flex justify-between">

                            <span class="text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->backendResponsable?->name ?? '—' }}
                            </span>

                        </div>

                        @if ($this->record->backend_repo_url)
                            <a href="{{ $this->record->backend_repo_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Repositorio</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        @if ($this->record->backend_docs_url)
                            <a href="{{ $this->record->backend_docs_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Documentación</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                    </div>

                </x-filament::section>

                {{-- DATABASE --}}
                <x-filament::section compact>

                    <x-slot name="heading">
                        Database
                    </x-slot>

                    <div class="space-y-3">

                        <div class="flex justify-between">

                            <span class="text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->databaseResponsable?->name ?? '—' }}
                            </span>

                        </div>

                        @if ($this->record->database_modelo_url)
                            <a href="{{ $this->record->database_modelo_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Modelo ER</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        @if ($this->record->database_script)
                            <div class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Script SQL</span>

                                <span class="text-gray-400">
                                    Disponible
                                </span>

                            </div>
                        @endif

                    </div>

                </x-filament::section>


            </div>

        </x-filament::section>

        {{-- OPERACIONES --}}
        <x-filament::section>

            <x-slot name="heading">
                Operaciones
            </x-slot>

            <div class="grid gap-6 lg:grid-cols-2">

                {{-- INFRAESTRUCTURA --}}
                <x-filament::section compact>

                    <x-slot name="heading">
                        Infraestructura
                    </x-slot>

                    <div class="space-y-3">

                        <div class="flex justify-between">

                            <span class="text-gray-400">
                                Responsable
                            </span>

                            <span>
                                {{ $this->record->infraestructuraResponsable?->name ?? '—' }}
                            </span>

                        </div>

                        @if ($this->record->infra_repo_url)
                            <a href="{{ $this->record->infra_repo_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Repositorio</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        @if ($this->record->infra_docs_url)
                            <a href="{{ $this->record->infra_docs_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>Documentación</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                    </div>

                </x-filament::section>


                {{-- ENTORNOS --}}
                <x-filament::section compact>

                    <x-slot name="heading">
                        Entornos
                    </x-slot>

                    <div class="space-y-3">
                        {{-- PRODUCCION --}}
                        @if ($this->record->deploy_produccion)
                            <a href="{{ $this->record->deploy_produccion }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>🚀 Producción</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        {{-- DESARROLLO --}}
                        @if ($this->record->deploy_desarrollo)
                            <a href="{{ $this->record->deploy_desarrollo }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>🛠 Desarrollo</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        {{-- QA (Quality Assurance) --}}
                        @if ($this->record->deploy_qa)
                            <a href="{{ $this->record->deploy_qa }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>🧪 QA</span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                    </div>

                </x-filament::section>


            </div>

        </x-filament::section>

        {{-- DOCUMENTACIÓN --}}
        <x-filament::section>

            <x-slot name="heading">
                Documentación y Promoción
            </x-slot>

            <div class="grid gap-6 lg:grid-cols-2">

                <x-filament::section compact>

                    <x-slot name="heading">
                        Documentación
                    </x-slot>

                    {{-- TARJETA DOCUMENTACIÓN --}}
                    <div class="space-y-3">

                        {{-- WIKI --}}
                        @if ($this->record->wiki_url)
                            <a href="{{ $this->record->wiki_url }}" target="_blank"
                                class="flex justify-between rounded-lg border border-gray-800 px-3 py-2">
                                <span>
                                    📚 Wiki
                                </span>

                                <span class="text-primary-400">
                                    Abrir
                                </span>

                            </a>
                        @endif

                        {{-- MANUAL TÉCNICO --}}
                        @if ($this->record->manual_tecnico)
                            <div
                                class="
                                    flex
                                    justify-between
                                    rounded-lg
                                    border
                                    border-gray-800
                                    px-3
                                    py-2
                                ">
                                <span>
                                    🛠 Manual Técnico
                                </span>

                                <span class="text-gray-400">
                                    Disponible
                                </span>

                            </div>
                        @endif

                        {{-- MANUAL USUARIO --}}
                        @if ($this->record->manual_usuario)
                            <div
                                class="
                                    flex
                                    justify-between
                                    rounded-lg
                                    border
                                    border-gray-800
                                    px-3
                                    py-2
                                ">
                                <span>
                                    👤 Manual Usuario
                                </span>

                                <span class="text-gray-400">
                                    Disponible
                                </span>

                            </div>
                        @endif

                    </div>
                </x-filament::section>

                {{-- TARJETA PROMOCIÓN --}}
                <x-filament::section compact>

                    <x-slot name="heading">
                        Promoción
                    </x-slot>

                    <div class="space-y-3">

                        {{-- BANNER PROMOCIONAL --}}
                        @if ($this->record->imagen_promocional)
                            <div class="space-y-2 border border-gray-800 rounded-xl overflow-hidden">

                                {{--
                                <div class="text-red-400">
                                    {{ asset('storage/' . $this->record->imagen_promocional) }}
                                </div>
                                --}}

                                <img src="{{ asset('storage/' . $this->record->imagen_promocional) }}" alt="Banner"
                                    class="w-full h-56 object-cover border border-green-500">

                            </div>
                        @endif

                        {{-- VIDEO PROMOCIONAL --}}
                        @php

                            $youtubeId = null;

                            if ($this->record->video_url) {
                                preg_match(
                                    '/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/',
                                    $this->record->video_url,
                                    $matches,
                                );

                                $youtubeId = $matches[1] ?? null;
                            }

                        @endphp
                        @if ($youtubeId)
                            <div
                                class="
                                    overflow-hidden
                                    rounded-xl
                                    border
                                    border-gray-800
                                ">

                                <iframe class="aspect-video w-full"
                                    src="https://www.youtube.com/embed/{{ $youtubeId }}" allowfullscreen></iframe>

                            </div>
                        @endif
                        @if ($this->record->video_url)
                            <a href="{{ $this->record->video_url }}" target="_blank" class="text-primary-400">
                                Ver en YouTube →
                            </a>
                        @endif

                        {{-- ARCHIVO DE VIDEO --}}
                        @if ($this->record->video_local)
                            <div
                                class="
                                    flex
                                    justify-between
                                    rounded-lg
                                    border
                                    border-gray-800
                                    px-3
                                    py-2
                                ">
                                <span>
                                    📹 Archivo de Video
                                </span>

                                <span class="text-gray-400">
                                    Disponible
                                </span>

                            </div>
                        @endif

                    </div>

                </x-filament::section>

            </div>

        </x-filament::section>

        {{-- ROADMAP --}}

        <x-filament::section>

            <x-slot name="heading">

                Roadmap del proyecto

            </x-slot>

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


    </div>

</x-filament-panels::page>
