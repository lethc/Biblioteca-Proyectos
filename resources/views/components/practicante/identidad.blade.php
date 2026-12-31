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

                <a href="https://wa.me/{{ preg_replace('/\D/', '', $record->telefono) }}" target="_blank"
                    class="text-sm text-emerald-700 dark:text-emerald-400 hover:underline">
                    {{ $record->telefono }}
                </a>

            </div>
        @endif

        @if ($record->github_url)
            <div class="mt-3 flex items-center gap-2">

                <x-heroicon-o-code-bracket class="h-4 w-4 text-gray-500 dark:text-gray-400" />

                <a href="{{ $record->github_url }}" target="_blank" class="text-sm text-primary-600 dark:text-primary-400 hover:underline">
                    GitHub
                </a>

            </div>
        @endif


    </div>


    <div class="border-t border-gray-200 dark:border-gray-800 pt-8">

        {{-- Tecnología --}}
        @include('components.practicante.tecnologias')

    </div>

</aside>
