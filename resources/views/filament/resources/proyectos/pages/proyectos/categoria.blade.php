<p>
    @if ($proyecto->categoria)
        <x-muestra-de-color :color="$proyecto->categoria->color" />{{ $proyecto->categoria->nombre }}
    @else
        <span class="suave">Sin categoría</span>
    @endif
</p>
