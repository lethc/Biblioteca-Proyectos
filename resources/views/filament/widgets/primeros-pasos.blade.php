<x-filament-widgets::widget>
    <x-filament::section heading="Primeros pasos" :description="collect($pasos)->where('hecho', true)->count().' de '.count($pasos).' hechos'">

        <ol class="divide-y divide-gray-200 dark:divide-white/10">
            @foreach ($pasos as $paso)
                <li class="flex flex-wrap items-center gap-x-3 gap-y-2 py-3 first:pt-0 last:pb-0">

                    <x-filament::icon :icon="$paso['hecho'] ? 'heroicon-s-check-circle' : 'heroicon-o-minus-circle'"
                        @class([
                            'size-6 shrink-0',
                            'text-success-700 dark:text-success-400' => $paso['hecho'],
                            'text-gray-400 dark:text-gray-500' => ! $paso['hecho'],
                        ]) />

                    <div class="min-w-0 flex-1 basis-48">
                        <p class="text-sm font-medium">
                            {{ $paso['titulo'] }}
                            @if ($paso['hecho'])
                                <span class="sr-only">(hecho)</span>
                            @endif
                        </p>
                        @unless ($paso['hecho'])
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $paso['texto'] }}</p>
                        @endunless
                    </div>

                    @if (! $paso['hecho'] && $paso['enlace'])
                        <x-filament::button tag="a" :href="$paso['enlace']" size="sm" color="gray">
                            {{ $paso['accion'] }}
                        </x-filament::button>
                    @endif

                </li>
            @endforeach
        </ol>

        @if ($sinGrupo)
            <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                Todavía no tienes grupo. Te lo asigna un administrador, y entonces verás a tus compañeros.
            </p>
        @endif

    </x-filament::section>
</x-filament-widgets::widget>
