@props(['activo' => false, 'total', 'peligro' => false])

<button type="button" aria-pressed="{{ $activo ? 'true' : 'false' }}" {{ $attributes->class(['filtro', 'peligro' => $peligro]) }}>
    {{ $slot }} <span class="font-semibold">{{ $total }}</span>
</button>
