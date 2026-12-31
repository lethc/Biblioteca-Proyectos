<x-filament-widgets::widget class="h-full">
    <x-filament::section :heading="$titulo" :description="$resumen" class="h-full">

        @if ($mayor === 0)
            <p class="text-sm text-gray-500 dark:text-gray-400">Todavía no hay nada que contar.</p>
        @else
            <div class="@container">
                <ul @class(['grafico', 'grafico-de-pie' => $dePie])>
                    @foreach ($barras as $barra)
                        @php
                            $color = $barra['color'] ?? 'primary';
                            // Sobre blanco, el amarillo y el verde necesitan un tono más.
                            $tono = in_array($color, ['warning', 'success']) ? 700 : 600;
                        @endphp
                        <li>
                            <a href="{{ $barra['enlace'] }}"
                                style="--parte: {{ round($barra['total'] / $mayor, 4) }}; --claro: var(--{{ $color }}-{{ $tono }}); --oscuro: var(--{{ $color }}-400)">

                                <span class="nombre">
                                    @isset($barra['icono'])
                                        <x-filament::icon :icon="$barra['icono']" class="icono" />
                                    @endisset
                                    <span>{{ $barra['nombre'] }}</span>
                                </span>

                                <span class="medida">
                                    <span class="barra" @if ($barra['total'] === 0) hidden @endif></span>
                                    <span class="total">{{ $barra['total'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

    </x-filament::section>
</x-filament-widgets::widget>
