@php
    $telefono = $getRecord()->telefono;
@endphp

@if (filled($telefono))

    @php
        $numero = preg_replace('/\D/', '', $telefono);
    @endphp

    <a
        href="https://wa.me/{{ $numero }}"
        target="_blank"
        onclick="event.stopPropagation();"
        class="
            inline-flex
            items-center
            gap-2
            rounded-md
            border
            border-emerald-600/40
            bg-emerald-500/10
            px-2.5
            py-1
            text-sm
            font-medium
            text-emerald-700 dark:text-emerald-400
            transition
            hover:bg-emerald-500/20
        "
        title="Abrir conversación en WhatsApp"
    >

        {{-- ICONO --}}

        <svg
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 32 32"
            class="h-4 w-4 fill-current"
        >
            <path d="M19.11 17.23c-.29-.14-1.72-.85-1.99-.95-.27-.1-.47-.14-.67.15-.2.29-.77.95-.95 1.15-.17.2-.35.22-.64.07-.29-.14-1.24-.46-2.36-1.48-.88-.79-1.48-1.77-1.65-2.06-.17-.29-.02-.45.13-.59.13-.13.29-.35.43-.52.14-.17.19-.29.29-.49.1-.2.05-.37-.02-.52-.07-.14-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.29-1.04 1.02-1.04 2.49 0 1.47 1.07 2.89 1.22 3.09.15.2 2.09 3.2 5.06 4.48.71.31 1.27.49 1.71.63.72.23 1.37.2 1.88.12.57-.08 1.72-.7 1.97-1.37.24-.67.24-1.25.17-1.37-.07-.12-.27-.2-.56-.34z"/>
            <path d="M16.02 3C8.83 3 3 8.82 3 16c0 2.58.75 5.09 2.18 7.24L3 29l5.95-2.13A12.95 12.95 0 0 0 16.02 29C23.2 29 29 23.18 29 16S23.2 3 16.02 3zm0 23.5c-2.14 0-4.22-.58-6.04-1.69l-.43-.25-3.53 1.26 1.3-3.44-.28-.45A10.44 10.44 0 0 1 5.5 16c0-5.8 4.72-10.52 10.52-10.52S26.54 10.2 26.54 16 21.82 26.5 16.02 26.5z"/>
        </svg>

        <span>{{$telefono}}</span>

    </a>

@else

    <span class="text-gray-500 dark:text-gray-400 text-sm">

        —

    </span>

@endif
