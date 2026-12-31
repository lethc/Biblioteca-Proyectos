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

            <p class="text-sm text-gray-500 dark:text-gray-400">
                No hay tecnologías registradas.
            </p>
        @endforelse

    </div>

</div>
