{{-- Objetivos --}}

<div>

    <h2 class="mb-4 text-xl font-semibold">
        Objetivos
    </h2>

    @if (blank($record->objetivos))
        <p class="italic text-gray-500 dark:text-gray-400">
            Este practicante todavía no ha escrito sus objetivos.
        </p>
    @else
        <ul class="space-y-3">
            @foreach ($record->objetivos as $objetivo)
                <li class="flex items-start gap-3">
                    @if ($objetivo['cumplido'] ?? false)
                        <x-heroicon-s-check-circle class="mt-0.5 h-5 w-5 shrink-0 text-success-600 dark:text-success-400" aria-hidden="true" />
                    @else
                        <x-heroicon-o-minus-circle class="mt-0.5 h-5 w-5 shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true" />
                    @endif
                    <span>
                        {{ $objetivo['texto'] }}
                        <span class="block text-sm text-gray-500 dark:text-gray-400">
                            {{ $objetivo['cumplido'] ?? false ? 'Cumplido' : 'En curso' }}
                        </span>
                    </span>
                </li>
            @endforeach
        </ul>
    @endif

</div>
