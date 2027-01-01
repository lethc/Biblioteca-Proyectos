@php
    use App\Enums\Estado;
    use App\Filament\Resources\Users\UserResource;

    $esAdmin = $persona->hasRole('admin');
    $pendiente = ! $persona->estaAprobado();
    $soyYo = $persona->is(auth()->user());
    $whatsapp = preg_replace('/\D/', '', $persona->telefono ?? '');
    $falta = $esAdmin || $pendiente ? [] : $persona->camposPerfilPendientes();
    $proyectos = $persona->proyectosParticipando();
    $aCargo = $proyectos->where('rol_en_proyecto', 'Responsable')->count();
    // Lo que tiene en marcha o, si no hay nada, lo siguiente que le toca.
    $enMarcha = $persona->tareas->where('estado', Estado::EnProgreso);
    $tareas = $enMarcha->isNotEmpty() ? $enMarcha : $persona->tareas->take(1);
@endphp

<div class="titular">
    <x-foto-persona :user="$persona" class="size-14 text-lg" />
    <div>
        <h2>
            {{ $persona->name }}
            <x-filament::icon-button icon="heroicon-o-pencil" size="sm" label="Editar los datos de {{ $persona->name }}" wire:click="mountAction('editar', { persona: {{ $persona->id }} })" />
        </h2>
        <p class="contacto">
            <a href="mailto:{{ $persona->email }}">{{ $persona->email }}</a>
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><span class="sr-only">WhatsApp: </span>{{ $persona->telefono }}</a>
            @endif
            <a href="{{ UserResource::getUrl('view', ['record' => $persona]) }}">Ver su perfil</a>
        </p>
    </div>
</div>

<section>
    <h3>Su cuenta</h3>
    <dl class="cuenta">
        @if (! $pendiente)
            <dt>Grupo</dt>
            <dd><x-cambiar-de-sitio :id="$persona->id" :actual="$persona->grupo_id" :opciones="$grupos" vacio="Sin grupo" etiqueta="Grupo de {{ $persona->name }}" /></dd>
        @endif

        <dt>Rol</dt>
        <dd>
            @if ($soyYo)
                Administrador. <span class="suave">No puedes cambiar tu propio rol.</span>
            @else
                <div class="roles" role="group" aria-label="Rol de {{ $persona->name }}">
                    @foreach (['practicante' => 'Practicante', 'admin' => 'Administrador'] as $rol => $nombre)
                        @if (($rol === 'admin') === $esAdmin)
                            <x-filament::button size="sm" outlined aria-pressed="true" wire:key="rol-{{ $rol }}-suyo">{{ $nombre }}</x-filament::button>
                        @else
                            <x-filament::button size="sm" color="gray" aria-pressed="false" wire:key="rol-{{ $rol }}"
                                wire:click="mountAction('cambiarRol', { persona: {{ $persona->id }}, rol: '{{ $rol }}' })">{{ $nombre }}</x-filament::button>
                        @endif
                    @endforeach
                </div>
            @endif
        </dd>

        <dt>Acceso</dt>
        <dd>
            @if ($pendiente)
                <x-filament::button size="sm" wire:click="mountAction('aprobar', { persona: {{ $persona->id }} })">Aprobar</x-filament::button>
                <span class="suave">Pidió entrar {{ $persona->created_at->diffForHumans() }}</span>
            @elseif ($esAdmin)
                <span class="suave">Un administrador siempre puede entrar.</span>
            @else
                <button type="button" role="switch" aria-checked="true" aria-label="Acceso de {{ $persona->name }}"
                    @class(['fi-toggle fi-toggle-on', ...\Filament\Support\get_component_color_classes(\Filament\Support\View\Components\ToggleComponent::class, 'primary')])
                    wire:click="mountAction('retirarAcceso', { persona: {{ $persona->id }} })"><div><div></div></div></button>
                Puede entrar
            @endif
        </dd>
    </dl>
</section>

@if (! $pendiente && (! $esAdmin || $proyectos->isNotEmpty()))
    <section>
        <h3>En qué está <span class="suave">{{ $proyectos->isEmpty() ? 'Sin proyectos' : trans_choice('{1} 1 proyecto|[2,*] :count proyectos', $proyectos->count()).($aCargo ? ", {$aCargo} a su cargo" : '') }}</span></h3>
        <ul class="filas">
            @forelse ($tareas as $tarea)
                <li class="trabajo" wire:key="tarea-{{ $tarea->id }}">
                    <button type="button" aria-haspopup="dialog" wire:click="mountAction('verTarea', { tarea: {{ $tarea->id }} })">{{ $tarea->titulo }}</button>
                    <p>{{ $tarea->proyecto->nombre }}</p>
                    <p class="suave">{{ $enMarcha->isEmpty() ? 'Le toca ahora' : $tarea->estado->getLabel() }}</p>
                </li>
            @empty
                <li class="suave">Sin tareas por hacer</li>
            @endforelse
        </ul>
        @if ($falta)
            <p class="suave perfil-a-medias">Perfil al {{ $persona->porcentajePerfil() }} %. Falta: {{ implode(', ', $falta) }}.</p>
        @endif
    </section>
@endif

@can('delete', $persona)
    <p class="borrar">
        <x-filament::link tag="button" size="sm" color="danger" wire:click="mountAction('borrar', { persona: {{ $persona->id }} })">Borrar la cuenta</x-filament::link>
    </p>
@endcan
