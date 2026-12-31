@php
    $imagenes = $proyecto->imagenes->map(fn ($imagen) => route('archivos.ver', $imagen->ruta))->values();
    $hayVideo = $proyecto->video_url || $proyecto->video_local;
@endphp

<x-filament::section :heading="$imagenes->isEmpty() ? 'Video' : ($hayVideo ? 'Imágenes y video' : 'Imágenes')">
    <div class="space-y-4"
        x-data="{
            actual: null,
            imagenes: {{ Illuminate\Support\Js::from($imagenes) }},
            mover(pasos) {
                if (this.actual !== null) this.actual = (this.actual + pasos + this.imagenes.length) % this.imagenes.length
            },
        }"
        x-on:keydown.escape.window="actual = null" x-on:keydown.arrow-right.window="mover(1)" x-on:keydown.arrow-left.window="mover(-1)">

        @foreach ($imagenes->take(1) as $imagen)
            <button type="button" class="block w-full overflow-hidden rounded-xl" x-on:click="actual = 0" aria-label="Ampliar la imagen 1">
                <img src="{{ $imagen }}" alt="Imagen principal de {{ $proyecto->nombre }}" class="max-h-96 w-full object-cover transition hover:opacity-90">
            </button>
        @endforeach

        @if ($imagenes->count() > 1)
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                @foreach ($imagenes->skip(1) as $orden => $imagen)
                    <button type="button" class="overflow-hidden rounded-lg border border-gray-200 transition hover:border-primary-500 dark:border-white/10"
                        x-on:click="actual = {{ $orden }}" aria-label="Ampliar la imagen {{ $orden + 1 }}">
                        <img src="{{ $imagen }}" alt="" loading="lazy" class="h-20 w-full object-cover">
                    </button>
                @endforeach
            </div>
        @endif

        @if ($proyecto->youtube_id)
            <iframe class="aspect-video w-full rounded-xl" src="https://www.youtube.com/embed/{{ $proyecto->youtube_id }}"
                title="Video de {{ $proyecto->nombre }}" loading="lazy" allowfullscreen></iframe>
        @elseif ($proyecto->video_url)
            <x-ficha.enlace :href="$proyecto->video_url">Video del proyecto</x-ficha.enlace>
        @endif

        @if ($proyecto->video_local)
            <video controls preload="metadata" class="aspect-video w-full rounded-xl bg-black" src="{{ route('archivos.ver', $proyecto->video_local) }}"></video>
        @endif

        {{-- La imagen a pantalla completa --}}
        <div x-show="actual !== null" x-cloak x-transition.opacity x-trap.noscroll="actual !== null" x-on:click.self="actual = null"
            role="dialog" aria-modal="true" aria-label="Imagen ampliada"
            class="fixed inset-0 z-50 flex items-center justify-center gap-4 bg-black/90 p-4">

            <img x-bind:src="actual === null ? '' : imagenes[actual]" alt="" class="max-h-[85vh] max-w-[80vw] rounded-xl">

            <button type="button" x-on:click="actual = null" aria-label="Cerrar" class="absolute end-4 top-4 rounded-full p-2 text-white hover:bg-white/20">
                <x-filament::icon icon="heroicon-o-x-mark" class="size-7" />
            </button>

            @if ($imagenes->count() > 1)
                <button type="button" x-on:click="mover(-1)" aria-label="Imagen anterior" class="absolute start-4 rounded-full bg-black/50 p-2 text-white hover:bg-white/20">
                    <x-filament::icon icon="heroicon-o-chevron-left" class="size-7" />
                </button>
                <button type="button" x-on:click="mover(1)" aria-label="Imagen siguiente" class="absolute end-4 rounded-full bg-black/50 p-2 text-white hover:bg-white/20">
                    <x-filament::icon icon="heroicon-o-chevron-right" class="size-7" />
                </button>
            @endif
        </div>

    </div>
</x-filament::section>
