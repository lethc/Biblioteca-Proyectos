@php
    use App\Enums\Estado;
    use App\Filament\Resources\Practicantes\PracticanteResource;
    use App\Filament\Resources\Proyectos\ProyectoResource;

    $bio = \App\Support\RichTextRenderer::resumen($persona->bio);
    $enMarcha = $persona->tareas->where('estado', Estado::EnProgreso);
    // Si no ha empezado nada, al menos se sabe qué le toca.
    $tareas = $enMarcha->isNotEmpty() ? $enMarcha : $persona->tareas->take(1);
@endphp

<li class="companero" wire:key="persona-{{ $persona->id }}">
    <x-foto-persona :user="$persona" class="size-14 text-lg" />

    <div class="quien">
        <h3><a href="{{ PracticanteResource::getUrl('view', ['record' => $persona]) }}">{{ $persona->name }}</a></h3>
        @if ($bio)
            <p class="suave">{{ $bio }}</p>
        @endif
        @if ($proyectos->isNotEmpty())
            <p class="suave">
                {{ $persona->grupo ? "De {$persona->grupo->nombre}. " : '' }}Coinciden en
                @foreach ($proyectos as $proyecto)
                    <a href="{{ ProyectoResource::getUrl('vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>{{ $loop->last ? '.' : ($loop->remaining === 1 ? ' y' : ',') }}
                @endforeach
            </p>
        @endif
        @if ($persona->tecnologias->isNotEmpty())
            <ul class="sabe" aria-label="Tecnologías">
                @foreach ($persona->tecnologias as $tecnologia)
                    <li>{{ $tecnologia->nombre }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="ahora">
        <h4 class="suave">{{ $enMarcha->isEmpty() && $tareas->isNotEmpty() ? 'Le toca' : 'Ahora' }}</h4>
        @forelse ($tareas->take(3) as $tarea)
            <div>
                <button type="button" aria-haspopup="dialog" wire:click="mountAction('verTarea', { tarea: {{ $tarea->id }} })">{{ $tarea->titulo }}</button>
                <p class="suave">{{ $tarea->proyecto->nombre }}</p>
            </div>
        @empty
            <p class="suave">Sin tareas por hacer</p>
        @endforelse
        @if ($tareas->count() > 3)
            <p class="suave">y {{ $tareas->count() - 3 }} más</p>
        @endif
    </div>

    <div class="contacto">
        <a href="mailto:{{ $persona->email }}" title="{{ $persona->email }}">
            <x-filament::icon icon="heroicon-o-envelope" class="size-4" />Correo<span class="sr-only"> de {{ $persona->name }}</span>
        </a>
        @if ($numero = preg_replace('/\D/', '', $persona->telefono ?? ''))
            <a href="https://wa.me/{{ $numero }}" target="_blank" rel="noopener" title="{{ $persona->telefono }}">
                <x-filament::icon icon="heroicon-o-chat-bubble-oval-left" class="size-4" />WhatsApp<span class="sr-only"> de {{ $persona->name }}</span>
            </a>
        @endif
    </div>
</li>
