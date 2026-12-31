@props(['href'])

<x-filament::link :href="$href" target="_blank" rel="noopener" icon="heroicon-m-arrow-top-right-on-square" icon-position="after">
    {{ $slot }}
</x-filament::link>
