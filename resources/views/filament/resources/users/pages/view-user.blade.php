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
                                border-gray-300 dark:border-gray-700
                                bg-gray-100 dark:bg-gray-900
                                text-5xl
                                font-bold
                            ">

                            {{ $record->initials() }}

                        </div>



                        <h2 class="mt-6 text-3xl font-semibold">

                            {{ $record->name }}

                        </h2>

                        @if ($record->grupo)
                            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">

                                {{ $record->grupo->nombre }}

                            </p>
                        @endif

                        <div class="mt-6 flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">

                            <x-heroicon-o-envelope class="h-4 w-4" />

                            <span>{{ $record->email }}</span>

                        </div>
                        @if ($record->telefono)
                            <div class="mt-3 flex items-center gap-2">

                                <x-heroicon-o-phone class="h-4 w-4 text-emerald-700 dark:text-emerald-400" />

                                <a href="https://wa.me/{{ preg_replace('/\D/', '', $record->telefono) }}"
                                    target="_blank" class="text-sm text-emerald-700 dark:text-emerald-400 hover:underline">
                                    {{ $record->telefono }}
                                </a>

                            </div>
                        @endif

                        @if ($record->github_url)
                            <div class="mt-3 flex items-center gap-2">

                                <x-heroicon-o-code-bracket class="h-4 w-4 text-gray-500 dark:text-gray-400" />

                                <a href="{{ $record->github_url }}" target="_blank"
                                    class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
                                    GitHub
                                </a>

                            </div>
                        @endif


                    </div>


                    <div class="border-t border-gray-200 dark:border-gray-800 pt-8">

                        {{-- Tecnología --}}
                        <div>

                            <h3 class="mb-4 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">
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
                                            border-gray-300 dark:border-gray-700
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

                    @include('components.practicante.objetivos')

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
                            <div class="fi-prose max-w-none">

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
                            <div class="fi-prose max-w-none">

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
                            border-gray-200 dark:border-gray-800
                            bg-gray-50 dark:bg-gray-900/40
                            p-6
                        ">

                        <div class="flex items-start justify-between gap-4">

                            <h3 class="text-lg font-semibold">

                                {{ $proyecto->nombre }}

                            </h3>

                            @if (auth()->user()?->hasRole('admin'))
                                {{-- <a href="{{ route('filament.admin.resources.proyectos.vista', $proyecto) }}"
                                    class="
                                        rounded-lg
                                        p-2
                                        text-primary-600 dark:text-primary-400
                                        transition
                                        hover:bg-primary-500/10
                                    "
                                    title="Ver proyecto"> --}}

                                <a href="{{ \App\Support\FilamentUrl::withReturn('filament.admin.resources.proyectos.vista', [
                                    'record' => $proyecto,
                                ]) }}"
                                    class="
                                        rounded-lg
                                        p-2
                                        text-primary-600 dark:text-primary-400
                                        transition
                                        hover:bg-primary-500/10
                                    ">
                                    <x-heroicon-o-eye class="h-5 w-5" />
                                </a>
                            @endif

                        </div>

                        <span class="text-xs text-gray-500">

                            {{ $proyecto->estado?->getLabel() }}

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
                                        text-emerald-700 dark:text-emerald-400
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
                                        text-sky-700 dark:text-sky-400
                                    ">
                                    Miembro
                                </span>
                            @endif

                        </div>

                        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">

                            {{ \Illuminate\Support\Str::limit($proyecto->descripcion ?: 'Sin descripción.', 120) }}

                        </p>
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
