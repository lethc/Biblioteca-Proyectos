@php
    use App\Support\RichTextRenderer;
@endphp
<x-filament-panels::page>

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-8">

        <x-filament::section>

            <div class="grid gap-10 lg:grid-cols-[260px_1fr]">

                {{-- Columna izquierda --}}
                <aside class="space-y-10">

                    {{-- Identidad --}}

                    <div class="flex flex-col items-center text-center">

                        <div
                            class="
                                flex
                                h-32
                                w-32
                                items-center
                                justify-center
                                rounded-full
                                border
                                border-gray-700
                                bg-gray-900
                                text-5xl
                                font-bold
                            ">

                            {{ $record->initials() }}

                        </div>



                        <h2 class="mt-6 text-3xl font-semibold">

                            {{ $record->name }}

                        </h2>

                        @if ($record->grupo)
                            <p class="mt-2 text-sm text-gray-400">

                                {{ $record->grupo->nombre }}

                            </p>
                        @endif

                        <p class="mt-2 text-sm text-gray-400">

                            {{ $record->email }}

                        </p>

                        @if ($record->github_url)
                            <a href="{{ $record->github_url }}" target="_blank"
                                class="mt-4 inline-block text-primary-400 underline">
                                GitHub
                            </a>
                        @endif


                    </div>


                    <div class="border-t border-gray-800 pt-8">

                        {{-- Tecnología --}}
                        <div>

                            <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-400">
                                Tecnologías
                            </h3>

                            <div class="flex flex-wrap gap-3">

                                @forelse($record->tecnologias as $tecnologia)
                                    <div
                                        class="
                                            inline-flex
                                            items-center
                                            gap-1.5
                                            rounded-md
                                            border
                                            border-gray-700
                                            px-2.5
                                            py-1.5
                                        ">

                                        <img src="{{ $tecnologia->icon_url }}" alt="{{ $tecnologia->nombre }}"
                                            class="h-4 w-4">

                                        <span class="text-sm">

                                            {{ $tecnologia->nombre }}

                                        </span>

                                    </div>

                                @empty

                                    <p class="text-sm text-gray-500">
                                        No hay tecnologías registradas.
                                    </p>
                                @endforelse

                            </div>

                        </div>

                </aside>

                {{-- Columna derecha --}}
                <main class="space-y-10">

                    {{-- Biografía --}}

                    <div>

                        <h2 class="mb-4 text-xl font-semibold">
                            Biografía
                        </h2>

                        @php
                            $bio = RichTextRenderer::render($record->bio);
                        @endphp

                        @if (blank(trim(strip_tags($bio))))
                            <p class="italic text-gray-500">

                                Este practicante todavía no ha agregado una biografía.

                            </p>
                        @else
                            <div class="prose prose-invert max-w-none">

                                {!! $bio !!}

                            </div>
                        @endif

                    </div>

                    {{-- Experiencia --}}

                    <div>

                        <h2 class="mb-4 text-xl font-semibold">
                            Experiencia
                        </h2>

                        @php
                            $experiencia = RichTextRenderer::render($record->experiencia);
                        @endphp

                        @if (blank(trim(strip_tags($experiencia))))
                            <p class="italic text-gray-500">

                                Este practicante todavía no ha registrado su experiencia.

                            </p>
                        @else
                            <div class="prose prose-invert max-w-none">

                                {!! $experiencia !!}

                            </div>
                        @endif

                    </div>

                </main>

            </div>

        </x-filament::section>
        <x-filament::section>

            <x-slot name="heading">
                Proyectos
            </x-slot>

            <div class="grid gap-6 md:grid-cols-2">

                @forelse ($record->proyectosParticipando() as $proyecto)
                    <article
                        class="
                            rounded-xl
                            border
                            border-gray-800
                            bg-gray-900/40
                            p-6
                        ">

                        <h3 class="text-lg font-semibold">

                            {{ $proyecto->nombre }}

                        </h3>

                        <span class="text-xs text-gray-500">

                            {{ \Illuminate\Support\Str::headline($proyecto->estado) }}

                        </span>
                        <div class="mt-2">

                            @if ($proyecto->rol_en_proyecto === 'Responsable')
                                <span
                                    class="
                                        inline-flex
                                        items-center
                                        rounded-full
                                        bg-emerald-500/10
                                        px-2.5
                                        py-1
                                        text-xs
                                        font-medium
                                        text-emerald-400
                                    ">
                                    Responsable
                                </span>
                            @else
                                <span
                                    class="
                                        inline-flex
                                        items-center
                                        rounded-full
                                        bg-sky-500/10
                                        px-2.5
                                        py-1
                                        text-xs
                                        font-medium
                                        text-sky-400
                                    ">
                                    Miembro
                                </span>
                            @endif

                        </div>

                        <p class="mt-3 text-sm text-gray-400">

                            {{ \Illuminate\Support\Str::limit($proyecto->descripcion ?: 'Sin descripción.', 120) }}

                        </p>

                        {{--
                        <div class="mt-6">

                            <a href="/admin/proyectos/{{ $proyecto->id }}/vista"
                                class="text-primary-400 hover:underline">
                                Ver proyecto →
                            </a>

                        </div>
                        --}}
                    </article>

                @empty

                    <p class="text-sm text-gray-500">

                        Este practicante todavía no participa en ningún proyecto.

                    </p>
                @endforelse

            </div>

        </x-filament::section>

    </div>

</x-filament-panels::page>
