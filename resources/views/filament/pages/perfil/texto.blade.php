@php
    $html = \App\Support\RichTextRenderer::isEmpty($texto) ? '' : \App\Support\RichTextRenderer::render($texto);
    $abierto = $propio && $this->editando === $apartado;
@endphp

@if ($propio || $html)
    <section>
        <header>
            <h2>{{ $titulo }}</h2>
            @if ($propio && ! $abierto)
                @include('filament.pages.perfil.editar', ['que' => $que])
            @endif
        </header>

        @if ($abierto)
            @include('filament.pages.perfil.formulario')
        @elseif ($html)
            <div class="fi-prose max-w-none">{!! $html !!}</div>
        @else
            <p class="suave">{{ $vacio }}</p>
        @endif
    </section>
@endif
