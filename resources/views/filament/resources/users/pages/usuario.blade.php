@php
    use App\Enums\Estado;
    use App\Filament\Resources\Users\UserResource;

    $esAdmin = $persona->hasRole('admin');
    $soyYo = $persona->is(auth()->user());
    $whatsapp = preg_replace('/\D/', '', $persona->telefono ?? '');
    $falta = $esAdmin ? [] : $persona->camposPerfilPendientes();
    $proyectos = $persona->proyectosParticipando();
    $aCargo = $proyectos->where('rol_en_proyecto', 'Responsable')->count();
    $enMarcha = $persona->tareas->where('estado', Estado::EnProgreso);
    $tareas = $enMarcha->isNotEmpty() ? $enMarcha : $persona->tareas->take(1);
@endphp

<li class="companero" wire:key="persona-{{ $persona->id }}">
    <x-foto-persona :user="$persona" class="size-14 text-lg" />

    <div class="quien">
        <h3><a href="{{ UserResource::getUrl('view', ['record' => $persona]) }}">{{ $persona->name }}</a>{{ $soyYo ? ' (tú)' : '' }}</h3>
        <p class="contacto">
            <a href="mailto:{{ $persona->email }}">{{ $persona->email }}</a>
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><span class="sr-only">WhatsApp: </span>{{ $persona->telefono }}</a>
            @endif
        </p>
        @if ($pendiente)
            <p class="suave">{{ $persona->haTrabajado() ? 'Acceso retirado' : 'Pidió entrar '.$persona->created_at->diffForHumans() }}</p>
        @elseif ($falta)
            <p class="suave" title="Falta: {{ implode(', ', $falta) }}">
                Perfil al {{ $persona->porcentajePerfil() }} %{{ count($falta) <= 2 ? '. Falta: '.implode(' y ', $falta).'.' : '' }}
            </p>
        @endif
    </div>

    <div class="ahora">
        @if (! $pendiente && (! $esAdmin || $proyectos->isNotEmpty()))
            @forelse ($tareas->take(2) as $tarea)
                <div>
                    <button type="button" aria-haspopup="dialog" wire:click="mountAction('verTarea', { tarea: {{ $tarea->id }} })">{{ $tarea->titulo }}</button>
                    <p class="suave">{{ $enMarcha->isEmpty() ? 'Le toca, en ' : '' }}{{ $tarea->proyecto->nombre }}</p>
                </div>
            @empty
                <p class="suave">Sin tareas por hacer</p>
            @endforelse
            <p class="suave">
                {{ $tareas->count() > 2 ? 'y '.($tareas->count() - 2).' más. ' : '' }}{{ $proyectos->isEmpty() ? 'Sin proyectos' : trans_choice('{1} 1 proyecto|[2,*] :count proyectos', $proyectos->count()).($aCargo ? ", {$aCargo} a su cargo" : '') }}
            </p>
        @endif
    </div>

    <div class="acciones">
        @if ($pendiente)
            <x-filament::button size="sm" aria-label="Aprobar a {{ $persona->name }}" wire:click="mountAction('aprobar', { persona: {{ $persona->id }} })">Aprobar</x-filament::button>
            @if ($persona->sePuedeRechazar())
                <x-filament::button size="sm" color="gray" aria-label="Rechazar a {{ $persona->name }}" wire:click="mountAction('rechazar', { persona: {{ $persona->id }} })">Rechazar</x-filament::button>
            @endif
        @else
            <x-filament::link size="sm" icon="heroicon-m-pencil" :href="UserResource::getUrl('edit', ['record' => $persona])">
                Editar<span class="sr-only"> a {{ $persona->name }}</span>
            </x-filament::link>
        @endif

        @if (! $soyYo)
            <x-filament::dropdown placement="bottom-end" teleport>
                <x-slot name="trigger">
                    <x-filament::icon-button icon="heroicon-m-ellipsis-vertical" color="gray" label="Más acciones para {{ $persona->name }}" />
                </x-slot>
                <x-filament::dropdown.list>
                    @if ($pendiente)
                        <x-filament::dropdown.list.item tag="a" icon="heroicon-o-pencil" :href="UserResource::getUrl('edit', ['record' => $persona])">Editar</x-filament::dropdown.list.item>
                    @endif
                    <x-filament::dropdown.list.item icon="heroicon-o-key" x-on:click="close" wire:click="mountAction('cambiarRol', { persona: {{ $persona->id }} })">Cambiar rol</x-filament::dropdown.list.item>
                    @if (! $pendiente && ! $esAdmin)
                        <x-filament::dropdown.list.item icon="heroicon-o-no-symbol" color="danger" x-on:click="close" wire:click="mountAction('retirarAcceso', { persona: {{ $persona->id }} })">Retirar acceso</x-filament::dropdown.list.item>
                    @endif
                </x-filament::dropdown.list>
            </x-filament::dropdown>
        @endif
    </div>
</li>
