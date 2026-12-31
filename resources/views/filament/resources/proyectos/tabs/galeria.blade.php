 @if ($tab === 'galeria')
     @php

         $youtubeId = null;

         if ($this->record->video_url) {
             preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([\w-]+)/', $this->record->video_url, $matches);

             $youtubeId = $matches[1] ?? null;
         }

     @endphp
     @php
         $imagenes = $this->record->imagenes->values();

         $imagenesUrls = $imagenes->map(fn($img) => route('archivos.ver', $img->ruta))->toArray();
     @endphp

     <div
         x-data='{

        openImage: false,
        currentImage: 0,
        images: @json($imagenesUrls),

        videoModalOpen: false,
        videoModalType: "",
        videoModalUrl: ""

    }'>

         {{-- GALERIA --}}
         <x-filament::section>

             <x-slot name="heading">
                 🖼️ Galería Multimedia
             </x-slot>

             <div class="grid gap-6 lg:grid-cols-3">
                 <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-6">

                     <div class="text-sm text-gray-500 dark:text-gray-400 mb-2">
                         Repositorio principal
                     </div>

                     @if ($this->record->repositorio_url)
                         <a href="{{ $this->record->repositorio_url }}" target="_blank"
                             class="text-primary-600 dark:text-primary-400 hover:underline">
                             💻 Abrir repositorio →
                         </a>
                     @else
                         <div class="text-gray-500">
                             No existe repositorio registrado.
                         </div>
                     @endif

                 </div>
                 <div class="lg:col-span-2">

                     <div
                         class="
                            rounded-xl
                            border
                            border-gray-200 dark:border-gray-800
                            overflow-hidden
                        ">
                         @if ($this->record->imagenes->count())
                             <img src="{{ route('archivos.ver', $this->record->imagenes->first()->ruta) }}"
                                 class="
                                    w-full
                                    h-[400px]
                                    object-cover
                                    cursor-pointer
                                    hover:opacity-90
                                    transition
                                "
                                 @click="
                                    currentImage = 0;
                                    openImage = true;
                                ">
                         @else
                             <div
                                 class="
                                    h-[400px]
                                    flex
                                    items-center
                                    justify-center
                                    text-center
                                    text-gray-500
                                ">
                                 <div>

                                     <div class="text-6xl mb-4">
                                         🖼️
                                     </div>

                                     <div class="text-xl">
                                         Sin imágenes registradas
                                     </div>

                                 </div>
                             </div>
                         @endif

                     </div>

                 </div>

                 @if ($this->record->imagenes->count() > 1)
                     <div class="mt-8">
                         <div class="grid gap-4 md:grid-cols-4">
                             @foreach ($imagenes as $index => $imagen)
                                 <img src="{{ route('archivos.ver', $imagen->ruta) }}"
                                     @click="
                                        currentImage = {{ $index }};
                                        openImage = true;
                                    "
                                     class="
                                        rounded-lg
                                        border
                                        border-gray-200 dark:border-gray-800

                                        h-32
                                        w-full

                                        object-cover

                                        cursor-pointer

                                        hover:border-primary-500
                                        hover:scale-[1.02]

                                        transition
                                    ">
                             @endforeach
                         </div>
                     </div>
                 @endif

                 <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-6">

                     <h3 class="font-semibold mb-4">
                         📺 YouTube
                     </h3>

                     @if ($youtubeId)
                         <div class="aspect-video overflow-hidden rounded-xl">
                             <iframe class="h-full w-full" src="https://www.youtube.com/embed/{{ $youtubeId }}"
                                 allowfullscreen>
                             </iframe>
                         </div>
                         <button
                             class="
                                mt-3
                                w-full

                                rounded-lg

                                border
                                border-gray-300 dark:border-gray-700

                                py-2

                                hover:border-primary-500
                            "
                             @click="
                                videoModalType='youtube';
                                videoModalUrl='https://www.youtube.com/embed/{{ $youtubeId }}';
                                videoModalOpen=true;
                            ">
                             🔍 Ver en grande
                         </button>
                     @else
                         <div
                             class="
                             aspect-video
                             rounded-xl
                             border-2
                             border-dashed
                             border-gray-300 dark:border-gray-700

                             flex
                             items-center
                             justify-center

                             text-center
                             text-gray-500
                         ">
                             No existe video de YouTube.
                         </div>
                     @endif

                 </div>
                 <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-6">

                     <h3 class="font-semibold mb-4">
                         🎬 Video Local
                     </h3>

                     @if ($this->record->video_local)
                         <div class="aspect-video overflow-hidden rounded-xl">
                             <video controls class="h-full w-full object-cover">

                                 <source src="{{ route('archivos.ver', $this->record->video_local) }}">

                             </video>
                         </div>
                         <button
                             class="
                                mt-3
                                w-full

                                rounded-lg

                                border
                                border-gray-300 dark:border-gray-700

                                py-2

                                hover:border-primary-500
                            "
                             @click="
                                videoModalType='local';
                                videoModalUrl='{{ route('archivos.ver', $this->record->video_local) }}';
                                videoModalOpen=true;
                            ">
                             🔍 Ver en grande
                         </button>
                     @else
                         <div
                             class="
                             aspect-video
                             rounded-xl
                             border-2
                             border-dashed
                             border-gray-300 dark:border-gray-700

                             flex
                             items-center
                             justify-center

                             text-center
                             text-gray-500
                         ">
                             No existe video local.
                         </div>
                     @endif

                 </div>
             </div>

         </x-filament::section>

         @include('filament.resources.proyectos.components.media-modals')

     </div>

 @endif
