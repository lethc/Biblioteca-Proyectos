{{-- MODAL IMAGEN --}}

<div x-show="openImage" x-transition x-cloak
    class="
        fixed
        inset-0
        z-50
        flex
        items-center
        justify-center
        bg-black/90
        backdrop-blur-md
    "
    @keydown.escape.window="openImage = false"
    @keydown.arrow-right.window="
        currentImage =
        (currentImage + 1) %
        {{ count($imagenesUrls) }}
    "
    @keydown.arrow-left.window="
        currentImage =
        (currentImage - 1 + {{ count($imagenesUrls) }})
        %
        {{ count($imagenesUrls) }}
    ">

    {{-- Fondo --}}
    <div class="absolute inset-0" @click="openImage = false"></div>

    {{-- Botón cerrar --}}
    <button @click="openImage = false"
        class="
            absolute
            top-6
            right-6
            z-20

            text-white
            text-5xl

            hover:text-primary-400

            transition
        ">
        ×
    </button>


    {{-- Flecha izquierda --}}
    <button
        class="
            absolute
            left-6
            text-5xl
            text-white
            z-10
        "
        @click="
            currentImage =
            (currentImage - 1 + {{ count($imagenesUrls) }})
            %
            {{ count($imagenesUrls) }}
        ">
        ←
    </button>

    {{-- Imagen --}}
    <img :src="images[currentImage]"
        class="
            max-h-[85vh]
            max-w-[85vw]
            rounded-2xl
            shadow-2xl
            relative
            z-10
        "
        @click.stop>

    {{-- Flecha derecha --}}
    <button
        class="
            absolute
            right-6
            text-5xl
            text-white
            z-10
        "
        @click="
            currentImage =
            (currentImage + 1)
            %
            {{ count($imagenesUrls) }}
        ">
        →
    </button>

</div>

{{-- MODAL VIDEO --}}

<div x-show="videoModalOpen" x-transition x-cloak
    class="
        fixed
        inset-0
        z-[9999]

        bg-black/95

        flex
        items-center
        justify-center

        p-6
    ">
    <div class="absolute inset-0" @click="videoModalOpen = false">
    </div>
    <button @click="videoModalOpen = false"
        class="
            absolute
            top-6
            right-8

            text-white
            text-5xl

            z-20
        ">
        ×
    </button>
    <div
        class="
        relative
        z-10

        w-full
        max-w-6xl
    ">

        <template x-if="videoModalType === 'youtube'">

            <iframe :src="videoModalUrl"
                class="
                    w-full
                    aspect-video
                    rounded-2xl
                "
                allowfullscreen></iframe>

        </template>

        <template x-if="videoModalType === 'local'">

            <video :src="videoModalUrl" controls autoplay
                class="
                    w-full
                    max-h-[90vh]
                    rounded-2xl
                "></video>

        </template>

    </div>

</div>
