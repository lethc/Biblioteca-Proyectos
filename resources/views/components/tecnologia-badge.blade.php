<div
    class="
        inline-flex
        items-center
        gap-2

        rounded-lg

        border
        border-primary-500/30

        bg-primary-500/10

        px-3
        py-1
    "
>

    <img
        src="{{ $tecnologia->icon_url }}"
        alt="{{ $tecnologia->nombre }}"
        class="h-4 w-4"
        loading="lazy"
        onerror="this.remove()"
    >

    <span>
        {{ $tecnologia->nombre }}
    </span>

</div>
