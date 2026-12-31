@props(['nombre'])

<div>
    <dt class="text-gray-500 dark:text-gray-400">{{ $nombre }}</dt>
    <dd class="mt-1 font-medium">{{ $slot }}</dd>
</div>
