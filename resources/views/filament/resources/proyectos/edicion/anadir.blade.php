@props(['rotulo' => null, 'campos', 'foco' => null, 'de' => null])

{{-- Cada botón enseña su campo, y desaparece. --}}
<div class="anadir" x-cloak x-show="@js(array_keys($campos)).some((campo) => ! abiertos[campo])">
    @if ($rotulo)
        <p class="rotulo">{{ $rotulo }}</p>
    @endif
    <div class="botones">
        @foreach ($campos as $campo => $nombre)
            <button type="button" x-show="! abiertos.{{ $campo }}" x-on:click="abrir('{{ $campo }}', '{{ $foco ?? $campo }}')">
                <x-filament::icon icon="heroicon-m-plus" class="size-4" />
                {{ $nombre }}
                @if ($de)
                    <span class="sr-only">{{ $de }}</span>
                @endif
            </button>
        @endforeach
    </div>
</div>
