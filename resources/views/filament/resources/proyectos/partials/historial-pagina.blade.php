<ol class="divide-y divide-gray-200 dark:divide-white/10">
    @foreach ($versiones as $version)
        <li class="flex items-center justify-between gap-4 py-3">
            <div class="min-w-0 text-sm">
                <p class="font-medium">{{ $version->momento() }}</p>
                <p class="truncate text-gray-500 dark:text-gray-400">
                    {{ $version->usuario?->name ?? 'Usuario eliminado' }}
                </p>
            </div>

            @if ($loop->first)
                <x-filament::badge color="success">Actual</x-filament::badge>
            @else
                <x-filament::link tag="button" wire:click="abrirPagina({{ $pagina->es_readme ? 'null' : $pagina->id }}, {{ $version->id }})">
                    Ver
                    <span class="sr-only">la versión del {{ $version->momento() }}</span>
                </x-filament::link>
            @endif
        </li>
    @endforeach
</ol>
