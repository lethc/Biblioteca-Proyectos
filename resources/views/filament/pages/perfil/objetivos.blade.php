@php($objetivos = $record->objetivos ?? [])

@if ($propio || $objetivos)
    <section>
        <header>
            <h2>Objetivos</h2>
            @if ($objetivos)
                <p class="suave">{{ collect($objetivos)->where('cumplido', true)->count() }} de {{ count($objetivos) }} cumplidos</p>
            @endif
        </header>

        @if ($objetivos)
            <ul class="objetivos">
                @foreach ($objetivos as $indice => $objetivo)
                    @php($cumplido = (bool) ($objetivo['cumplido'] ?? false))
                    <li wire:key="objetivo-{{ $indice }}-{{ md5($objetivo['texto']) }}" @class(['cumplido' => $cumplido])>
                        @if ($propio)
                            <x-filament::input.checkbox wire:key="marca-{{ $indice }}-{{ (int) $cumplido }}" wire:change="marcarObjetivo({{ $indice }})"
                                :checked="$cumplido" aria-label="Cumplido: {{ $objetivo['texto'] }}" />
                        @else
                            <x-filament::icon :icon="$cumplido ? 'heroicon-s-check-circle' : 'heroicon-o-minus-circle'" class="size-5 shrink-0" />
                        @endif

                        @if ($propio && $this->objetivoEditando === $indice)
                            <div class="min-w-0 flex-1">
                                <input type="text" wire:model="textoEditando" class="escribir" maxlength="255" aria-label="Objetivo"
                                    x-init="$el.focus()" wire:keydown.enter.prevent="guardarObjetivo"
                                    wire:keydown.escape.stop="cancelarObjetivo" wire:blur="guardarObjetivo">
                                @error('textoEditando')
                                    <p class="error">{{ $message }}</p>
                                @enderror
                            </div>
                        @elseif ($propio)
                            <button type="button" class="nombre" title="Cambiar el texto" wire:click="editarObjetivo({{ $indice }})">{{ $objetivo['texto'] }}</button>
                        @else
                            <span class="nombre">{{ $objetivo['texto'] }}<span class="sr-only">. {{ $cumplido ? 'Cumplido' : 'En curso' }}</span></span>
                        @endif

                        @if ($propio)
                            <x-filament::icon-button icon="heroicon-o-trash" color="gray" size="sm"
                                wire:click="quitarObjetivo({{ $indice }})" label="Quitar «{{ $objetivo['texto'] }}»" />
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($propio)
            <form wire:submit="crearObjetivo" class="nuevo" x-data>
                <x-filament::icon icon="heroicon-m-plus" class="size-5 shrink-0" />
                <input type="text" wire:model="objetivo" class="escribir" maxlength="255" aria-label="Nuevo objetivo"
                    placeholder="{{ $objetivos ? 'Añadir un objetivo' : 'Qué quieres aprender o conseguir' }}">
                <x-filament::button type="submit" size="sm" color="gray" x-show="$wire.objetivo" x-cloak>Añadir</x-filament::button>
            </form>
            @error('objetivo')
                <p class="error">{{ $message }}</p>
            @enderror
        @endif
    </section>
@endif
