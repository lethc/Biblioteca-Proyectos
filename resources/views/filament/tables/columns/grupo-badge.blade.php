@if ($getRecord()->grupo)

    <span
        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium text-[color-mix(in_oklab,var(--grupo)_55%,black)] dark:text-[color-mix(in_oklab,var(--grupo)_75%,white)]"
        style="
            --grupo: {{ $getRecord()->grupo->color }};
            background-color: {{ $getRecord()->grupo->color }}20;
            border: 1px solid {{ $getRecord()->grupo->color }}80;
        "
    >
        {{ $getRecord()->grupo->nombre }}
    </span>

@else

    <span class="text-gray-500 dark:text-gray-400 text-sm">
        —
    </span>

@endif
