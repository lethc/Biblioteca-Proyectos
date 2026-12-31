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

                    <a href="{{ \App\Support\FilamentUrl::withReturn('filament.admin.resources.proyectos.vista', [
                        'record' => $proyecto,
                    ]) }}"
                        title="Ver proyecto" aria-label="Ver proyecto {{ $proyecto->nombre }}"
                        class="
                            rounded-lg
                            p-2
                            text-primary-600 dark:text-primary-400
                            transition
                            hover:bg-primary-500/10
                        ">
                        <x-heroicon-o-eye class="h-5 w-5" />
                    </a>

                </div>

                <span class="text-xs text-gray-500 dark:text-gray-400">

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

            <p class="text-sm text-gray-500 dark:text-gray-400">

                Este practicante todavía no participa en ningún proyecto.

            </p>
        @endforelse

    </div>

</x-filament::section>
