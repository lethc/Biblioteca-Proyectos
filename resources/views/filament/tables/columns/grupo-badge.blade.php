@if ($getRecord()->grupo)

    <span
        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium"
        style="
            background-color: {{ $getRecord()->grupo->color }}20;
            color: {{ $getRecord()->grupo->color }};
            border: 1px solid {{ $getRecord()->grupo->color }}80;
        "
    >
        {{ $getRecord()->grupo->nombre }}
    </span>

@else

    <span class="text-gray-500 text-sm">
        —
    </span>

@endif
