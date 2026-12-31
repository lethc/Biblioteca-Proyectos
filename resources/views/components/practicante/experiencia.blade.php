{{-- Experiencia --}}

<div>

    <h2 class="mb-4 text-xl font-semibold">
        Experiencia
    </h2>

    @php
        $experiencia = \App\Support\RichTextRenderer::render($record->experiencia);
    @endphp

    @if (blank(trim(strip_tags($experiencia))))
        <p class="italic text-gray-500 dark:text-gray-400">

            Este practicante todavía no ha registrado su experiencia.

        </p>
    @else
        <div class="fi-prose max-w-none">

            {!! $experiencia !!}

        </div>
    @endif

</div>
