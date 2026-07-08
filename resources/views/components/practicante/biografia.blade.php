{{-- Biografía --}}

<div>

    <h2 class="mb-4 text-xl font-semibold">
        Biografía
    </h2>

    @php
        $bio = \App\Support\RichTextRenderer::render($record->bio);
    @endphp

    @if (blank(trim(strip_tags($bio))))
        <p class="italic text-gray-500">
            Este practicante todavía no ha agregado una biografía.
        </p>
    @else
        <div class="prose prose-invert max-w-none">
            {!! $bio !!}
        </div>
    @endif

</div>
