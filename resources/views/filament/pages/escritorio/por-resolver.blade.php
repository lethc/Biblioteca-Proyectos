@php
    use App\Filament\Pages\Dashboard;
    use App\Filament\Pages\Seguimiento;
    use App\Filament\Resources\Users\UserResource;
@endphp

<x-filament::section class="escritorio" :heading="$titular" :description="$resumen ?: null">
    @if ($cuentas->isEmpty() && $atrasadas->isEmpty() && $libres->isEmpty())
        <p class="suave">Aquí saldrán las cuentas por aprobar, las tareas atrasadas y quien se quede sin trabajo.</p>
    @endif

    @if ($cuentas->isNotEmpty())
        <h3 class="grupo">Esperan tu aprobación <span>{{ $cuentas->count() }}</span></h3>
        <ul>
            @foreach ($cuentas->take(Dashboard::FILAS) as $cuenta)
                <li class="fila" wire:key="cuenta-{{ $cuenta->id }}">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $cuenta->name }}</p>
                        <p class="suave wrap-anywhere">{{ $cuenta->email }}, {{ $cuenta->haTrabajado() ? 'con el acceso retirado' : 'se registró '.$cuenta->created_at->diffForHumans() }}</p>
                    </div>
                    <div class="final">
                        <x-filament::button size="sm" aria-label="Aprobar a {{ $cuenta->name }}" wire:click="mountAction('aprobar', { persona: {{ $cuenta->id }} })">
                            Aprobar
                        </x-filament::button>
                        @if ($cuenta->sePuedeRechazar())
                            <x-filament::button size="sm" color="gray" aria-label="Rechazar a {{ $cuenta->name }}" wire:click="mountAction('rechazar', { persona: {{ $cuenta->id }} })">
                                Rechazar
                            </x-filament::button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($cuentas->count() > Dashboard::FILAS)
            <x-filament::link class="mas" :href="UserResource::getUrl('index').'#pendientes'">Ver las {{ $cuentas->count() }} cuentas</x-filament::link>
        @endif
    @endif

    @if ($atrasadas->isNotEmpty())
        <h3 class="grupo">Atrasadas <span>{{ $atrasadas->count() }}</span></h3>
        <ul>
            @foreach ($atrasadas->take(Dashboard::FILAS) as $tarea)
                <li class="fila se-abre" wire:key="atrasada-{{ $tarea->id }}">
                    <div class="min-w-0">
                        <button type="button" class="abrir" aria-haspopup="dialog" wire:click="mountAction('verTarea', { tarea: {{ $tarea->id }} })">{{ $tarea->titulo }}</button>
                        <p class="suave">{{ $tarea->proyecto->nombre }}</p>
                    </div>
                    <div class="quien">
                        @if ($tarea->responsable)
                            <x-foto-persona :user="$tarea->responsable" class="size-7 text-[0.625rem]" />
                            <span>{{ $tarea->responsable->name }}</span>
                        @else
                            <span class="suave">Sin asignar</span>
                        @endif
                    </div>
                    <div class="final">
                        <p class="text-danger-700 dark:text-danger-400">{{ $tarea->textoEntrega() }}</p>
                        <x-filament::icon icon="heroicon-m-chevron-right" class="flecha" />
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($atrasadas->count() > Dashboard::FILAS)
            <x-filament::link class="mas" :href="Seguimiento::getUrl(['tareas' => 'atrasada'])">Ver las {{ $atrasadas->count() }} atrasadas</x-filament::link>
        @endif
    @endif

    @if ($libres->isNotEmpty())
        <h3 class="grupo">Sin tareas <span>{{ $libres->count() }}</span></h3>
        <ul>
            @foreach ($libres->take(Dashboard::FILAS) as $persona)
                <li class="fila" wire:key="libre-{{ $persona->id }}">
                    <div class="quien">
                        <x-foto-persona :user="$persona" class="size-7 text-[0.625rem]" />
                        <div class="min-w-0">
                            <p class="font-medium">{{ $persona->name }}</p>
                            <p class="suave">{{ $persona->grupo?->nombre ?? 'Sin grupo' }}</p>
                        </div>
                    </div>
                    <div class="final">
                        <x-filament::button size="sm" color="gray" aria-label="Darle una tarea a {{ $persona->name }}" wire:click="mountAction('darTarea', { persona: {{ $persona->id }} })">
                            Darle una
                        </x-filament::button>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($libres->count() > Dashboard::FILAS)
            <x-filament::link class="mas" :href="Seguimiento::getUrl(['quien' => 'libres'])">Ver a las {{ $libres->count() }} personas</x-filament::link>
        @endif
    @endif
</x-filament::section>
