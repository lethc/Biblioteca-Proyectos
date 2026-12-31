@props(['href'])

<a href="{{ $href }}" target="_blank" rel="noopener"
    class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 px-3 py-2 text-sm transition hover:border-primary-500 dark:border-white/10 dark:hover:border-primary-500">
    <span class="min-w-0 truncate">{{ $slot }}</span>
    <span class="flex shrink-0 items-center gap-1 text-primary-600 dark:text-primary-400">
        Abrir
        <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="size-4" />
    </span>
</a>
