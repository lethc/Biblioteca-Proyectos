@if ($apartados)
    <ul class="apartados">
        @foreach ($apartados as $ancla => $apartado)
            <li><a href="#{{ $ancla }}" x-on:click="abierto = false">{{ $apartado }}</a></li>
        @endforeach
    </ul>
@endif
