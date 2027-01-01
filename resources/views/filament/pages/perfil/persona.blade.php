{{-- El perfil de una persona. Con «propio», cada apartado se edita en su sitio. --}}
@php
    use App\Support\FilamentUrl;
    use App\Support\RichTextRenderer;

    $editando = $propio ? $this->editando : null;
    $whatsapp = preg_replace('/\D/', '', $record->telefono ?? '');
    $proyectos = $record->proyectosParticipando();
    $sinContar = ! $propio && ! $record->objetivos && $record->tecnologias->isEmpty()
        && RichTextRenderer::isEmpty($record->bio) && RichTextRenderer::isEmpty($record->experiencia);
@endphp

<div class="perfil">
    <div class="identidad">
        <div class="foto">
            <x-foto-persona :user="$record" class="size-20 text-2xl sm:size-24 sm:text-3xl" />
            @if ($propio && $editando !== 'foto')
                <x-filament::link tag="button" size="sm" wire:click="editar('foto')">
                    {{ $record->avatar ? 'Cambiar' : 'Poner' }}<span class="sr-only"> la foto</span><span aria-hidden="true">{{ $record->avatar ? '' : ' foto' }}</span>
                </x-filament::link>
            @endif
        </div>

        <div class="datos">
            <h1>{{ $record->name }}</h1>
            @if ($record->grupo)
                <p class="suave">{{ $record->grupo->nombre }}</p>
            @endif

            <ul class="contacto">
                <li>
                    <x-filament::icon icon="heroicon-o-envelope" class="size-4 shrink-0" />
                    @if ($propio)
                        <span>{{ $record->email }}</span>
                    @else
                        <a href="mailto:{{ $record->email }}">{{ $record->email }}</a>
                    @endif
                </li>
                @if ($whatsapp)
                    <li>
                        <x-filament::icon icon="heroicon-o-chat-bubble-oval-left" class="size-4 shrink-0" />
                        <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><span class="sr-only">WhatsApp: </span>{{ $record->telefono }}</a>
                    </li>
                @endif
                @if ($record->github_url)
                    <li>
                        <x-filament::icon icon="heroicon-o-code-bracket" class="size-4 shrink-0" />
                        <a href="{{ $record->github_url }}" target="_blank" rel="noopener">GitHub</a>
                    </li>
                @endif
                @if ($propio && $editando !== 'contacto')
                    @foreach (array_keys(array_filter(['WhatsApp' => ! $whatsapp, 'GitHub' => ! $record->github_url])) as $falta)
                        <li>
                            <x-filament::link tag="button" size="sm" icon="heroicon-m-plus" wire:click="editar('contacto')"><span class="sr-only">Añadir </span>{{ $falta }}</x-filament::link>
                        </li>
                    @endforeach
                @endif
            </ul>
        </div>

        @if ($propio && $editando !== 'contacto')
            @include('filament.pages.perfil.editar', ['apartado' => 'contacto', 'que' => 'el contacto'])
        @endif
    </div>

    @if (in_array($editando, ['foto', 'contacto']))
        @include('filament.pages.perfil.formulario', ['que' => $editando === 'foto' ? 'la foto' : 'el contacto'])
    @endif

    @if ($propio)
        <p class="suave aviso">{{ $aviso }}</p>
    @elseif ($sinContar)
        <p class="suave">Todavía no ha completado su perfil.</p>
    @endif

    @include('filament.pages.perfil.texto', [
        'apartado' => 'bio', 'titulo' => 'Biografía', 'que' => 'la biografía', 'texto' => $record->bio,
        'vacio' => 'Cuenta qué estudias y qué te interesa. Es lo primero que se lee de ti en Compañeros.',
    ])

    @include('filament.pages.perfil.objetivos')

    @if ($propio || $record->tecnologias->isNotEmpty())
        <section>
            <header>
                <h2>Tecnologías</h2>
                @if ($propio && $editando !== 'tecnologias')
                    @include('filament.pages.perfil.editar', ['apartado' => 'tecnologias', 'que' => 'las tecnologías'])
                @endif
            </header>

            @if ($editando === 'tecnologias')
                @include('filament.pages.perfil.formulario', ['que' => 'las tecnologías'])
            @elseif ($record->tecnologias->isNotEmpty())
                <ul class="sabe">
                    @foreach ($record->tecnologias as $tecnologia)
                        <li>{{ $tecnologia->nombre }}</li>
                    @endforeach
                </ul>
            @else
                <p class="suave">Elige las que ya usas: así saben en qué puedes ayudar.</p>
            @endif
        </section>
    @endif

    @include('filament.pages.perfil.texto', [
        'apartado' => 'experiencia', 'titulo' => 'Experiencia', 'que' => 'la experiencia', 'texto' => $record->experiencia,
        'vacio' => 'Dónde has trabajado y qué has hecho, también en clase.',
    ])

    <section>
        <header>
            <h2>Proyectos</h2>
        </header>

        @if ($proyectos->isNotEmpty())
            <ul class="proyectos">
                @foreach ($proyectos as $proyecto)
                    @php($con = $proyecto->equipo()->reject(fn ($persona) => $persona->is($record))->map(fn ($persona) => str($persona->name)->before(' ')))
                    <li>
                        <a href="{{ FilamentUrl::withReturn('filament.admin.resources.proyectos.vista', ['record' => $proyecto]) }}">{{ $proyecto->nombre }}</a>
                        <span class="suave">{{ $proyecto->rol_en_proyecto }}{{ $con->isNotEmpty() ? ', con '.$con->join(', ', ' y ') : '' }}</span>
                        <span class="suave">{{ $proyecto->estado?->getLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="suave">{{ $propio ? 'Todavía no participas en ningún proyecto.' : 'Todavía no participa en ningún proyecto.' }}</p>
        @endif
    </section>
</div>
