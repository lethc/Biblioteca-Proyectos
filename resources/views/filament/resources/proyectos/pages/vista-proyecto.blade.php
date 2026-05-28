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

                <x-filament::badge
                    color="warning"
                    size="lg"
                >

                    {{ str_replace('_', ' ', $this->record->estado) }}

                </x-filament::badge>

            </div>

        </x-filament::section>

        {{-- OBJETIVO --}}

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

        prose-hr:border-gray-700
    "
>
    {{--
    <h1 class="!text-red-500 text-6xl font-bold">
        TEST TYPOGRAPHY
    </h1>
    --}}
    {!! $this->record->objetivo !!}

</div>

        </x-filament::section>

        {{-- TECNOLOGÍAS --}}

        <x-filament::section>

            <x-slot name="heading">

                Tecnologías utilizadas

            </x-slot>

            <div class="flex flex-wrap gap-3 pt-2">

                @foreach($this->record->tecnologias as $tecnologia)

                    <x-filament::badge
                        color="primary"
                        size="lg"
                    >

                        {{ $tecnologia->nombre }}

                    </x-filament::badge>

                @endforeach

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

                                <p class="mt-1 text-sm text-gray-500">

                                    {{ str_replace('_', ' ', $item->estado) }}

                                </p>

                            </div>

                            <div class="text-sm font-medium text-gray-400">

                                {{ $item->progreso }}%

                            </div>

                        </div>

                        <div class="h-3 w-full overflow-hidden rounded-full bg-gray-800">

                            <div
                                class="h-3 rounded-full bg-primary-500 transition-all duration-500"
                                style="width: {{ $item->progreso }}%"
                            ></div>

                        </div>

                    </div>

                @empty

                    <div class="text-sm text-gray-500">

                        No hay roadmap items registrados.

                    </div>

                @endforelse

            </div>

        </x-filament::section>

        {{-- REPOSITORIO --}}

        @if($this->record->repositorio_url)

            <x-filament::section>

                <x-slot name="heading">

                    Repositorio

                </x-slot>

                <div class="pt-2">

                    <a
                        href="{{ $this->record->repositorio_url }}"
                        target="_blank"
                        class="text-primary-400 underline"
                    >

                        {{ $this->record->repositorio_url }}

                    </a>

                </div>

            </x-filament::section>

        @endif

    </div>

</x-filament-panels::page>
