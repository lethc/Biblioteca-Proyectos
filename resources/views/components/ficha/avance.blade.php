@props(['valor'])

{{-- La cifra o el estado van siempre escritos al lado. --}}
<span aria-hidden="true" {{ $attributes->class('block h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700') }}>
    <span class="block h-full rounded-full bg-primary-600 dark:bg-primary-400" style="width: {{ $valor }}%"></span>
</span>
