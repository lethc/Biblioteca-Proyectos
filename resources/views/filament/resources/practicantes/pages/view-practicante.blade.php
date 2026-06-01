<x-filament-panels::page>

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8">

        {{-- HEADER --}}

        <x-filament::section>

            <div class="flex items-start justify-between gap-6">

                <div class="space-y-4">

                    <div>

                        <h1 class="text-4xl font-bold tracking-tight">

                            {{ $record->name }}

                        </h1>

                        <p class="mt-2 text-sm text-gray-400">

                            {{ $record->email }}

                        </p>

                    </div>

                    @if($record->github_url)

                        <a
                            href="{{ $record->github_url }}"
                            target="_blank"
                            class="text-primary-400 underline"
                        >
                            GitHub
                        </a>

                    @endif

                </div>

                @if($record->grupo)

                    <x-filament::badge
                        color="primary"
                        size="lg"
                    >
                        {{ $record->grupo->nombre }}
                    </x-filament::badge>

                @endif

            </div>

        </x-filament::section>

        {{-- TECNOLOGÍAS --}}

        <x-filament::section>

            <x-slot name="heading">

                Tecnologías

            </x-slot>

            <div class="flex flex-wrap gap-3">

                @forelse($record->tecnologias as $tecnologia)

                    <div
                        class="
                            inline-flex
                            items-center
                            gap-2
                            rounded-lg
                            border
                            border-gray-700
                            px-3
                            py-2
                        "
                    >

                        <img
                            src="{{ $tecnologia->icon_url }}"
                            alt="{{ $tecnologia->nombre }}"
                            class="h-5 w-5"
                        >

                        <span>
                            {{ $tecnologia->nombre }}
                        </span>

                    </div>

                @empty

                    <p class="text-sm text-gray-500">

                        No hay tecnologías registradas.

                    </p>

                @endforelse
            </div>

        </x-filament::section>

        {{-- BIOGRAFÍA --}}

        <x-filament::section>

            <x-slot name="heading">

                Biografía

            </x-slot>

            <div class="prose prose-invert max-w-none">

                @php
                    $bio = json_decode($record->bio, true);
                @endphp

                @if(isset($bio['content']))

                    @foreach($bio['content'] as $block)

                        @if(($block['type'] ?? null) === 'paragraph')

                            <p class="mb-4 text-gray-200">

                                {{ $block['content'][0]['text'] ?? '' }}

                            </p>

                        @endif

                    @endforeach

                @endif

            </div>

        </x-filament::section>

        {{-- EXPERIENCIA --}}

        <x-filament::section>

            <x-slot name="heading">

                Experiencia

            </x-slot>

            <div class="prose prose-invert max-w-none">

                @php
                    $exp = json_decode($record->experiencia, true);
                @endphp

                @if(isset($exp['content']))

                    @foreach($exp['content'] as $block)

                        @if(($block['type'] ?? null) === 'bulletList')

                            <ul class="list-disc space-y-2 pl-5">

                                @foreach($block['content'] as $item)

                                    <li class="text-gray-200">

                                        {{ $item['content'][0]['content'][0]['text'] ?? '' }}

                                    </li>

                                @endforeach

                            </ul>

                        @endif

                    @endforeach

                @endif

            </div>

        </x-filament::section>

        {{-- PROYECTOS --}}

        <x-filament::section>

            <x-slot name="heading">

                Proyectos

            </x-slot>

            <div class="grid gap-5 md:grid-cols-2">

                @forelse($record->proyectos as $proyecto)

                    <div
                        class="
                            rounded-2xl
                            border
                            border-gray-800
                            bg-gray-900/40
                            p-5
                        "
                    >

                        <div class="space-y-3">

                            <h3 class="text-xl font-semibold">

                                {{ $proyecto->nombre }}

                            </h3>

                            <p class="text-sm text-gray-400">

                                {{ $proyecto->descripcion }}

                            </p>

                            <div class="pt-2">

                                <a
                                    href="/admin/proyectos/{{ $proyecto->id }}/vista"
                                    class="text-primary-400 underline"
                                >
                                    Ver proyecto
                                </a>

                            </div>

                        </div>

                    </div>

                @empty

                    <p class="text-sm text-gray-500">

                        Este practicante aún no tiene proyectos.

                    </p>

                @endforelse

            </div>

        </x-filament::section>

    </div>

</x-filament-panels::page>
