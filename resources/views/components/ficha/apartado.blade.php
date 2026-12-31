@props(['titulo'])

<section {{ $attributes->class('min-w-0') }}>
    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <h2 class="fi-section-header-heading text-gray-950 dark:text-white">{{ $titulo }}</h2>
        {{ $enlace ?? '' }}
    </div>

    {{ $slot }}
</section>
