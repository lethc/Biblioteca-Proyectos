@props([
    'record',
])
<div class="mx-auto flex w-full max-w-5xl flex-col gap-8">

    <x-filament::section>

        <div class="grid gap-10 lg:grid-cols-[260px_1fr]">

            @include('components.practicante.identidad')

            <main class="space-y-10">

                @include('components.practicante.objetivos')

                @include('components.practicante.biografia')

                @include('components.practicante.experiencia')

            </main>

        </div>

    </x-filament::section>

    @include('components.practicante.proyectos')

</div>
