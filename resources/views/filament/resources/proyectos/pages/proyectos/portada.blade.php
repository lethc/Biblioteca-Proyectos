<div class="portada" aria-hidden="true" style="--categoria: {{ $proyecto->categoria?->color ?? '#71717a' }}">
    @if ($portada = $proyecto->imagenes->first())
        <img src="{{ route('archivos.ver', $portada->ruta) }}" alt="" loading="lazy">
    @else
        {{ $proyecto->iniciales() }}
    @endif
</div>
