@php
    $imagenes = $record?->imagenes ?? collect();
@endphp

<div class="grid grid-cols-4 gap-3">

    @forelse ($imagenes as $imagen)
        <img src="{{ route('archivos.ver', $imagen->ruta) }}"
            class="
                h-24
                w-full
                rounded-lg
                object-cover
                border
                border-gray-800
            ">

    @empty

        <div class="col-span-4 text-sm text-gray-500">

            No hay imágenes registradas.

        </div>
    @endforelse

</div>
