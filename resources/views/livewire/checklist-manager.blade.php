<section>
    <div class="rotulo">
        <h3>Subtareas</h3>
        @if ($this->totalSubtareas)
            <p class="suave">{{ $this->subtareasCompletadas }} de {{ $this->totalSubtareas }} hechas</p>
        @endif
    </div>

    @if ($this->totalSubtareas)
        <ul class="subtareas">
            @foreach ($roadmapItem->checklistItems as $item)
                <li wire:key="checklist-item-{{ $item->id }}" @class(['hecha' => $item->completado])>
                    <x-filament::input.checkbox wire:key="checkbox-{{ $item->id }}" wire:change="toggleChecklist({{ $item->id }})"
                        :checked="(bool) $item->completado" :disabled="! $puedeEditar" aria-label="Hecha: {{ $item->titulo }}" />

                    @if ($subtareaEditando === $item->id)
                        <div class="min-w-0 flex-1">
                            <input type="text" wire:model="tituloEditando" class="escribir" aria-label="Nombre de la subtarea"
                                x-init="$el.focus()" wire:keydown.enter.prevent="guardarEdicion"
                                wire:keydown.escape.stop="cancelarEdicion" wire:blur="guardarEdicion">
                            @error('tituloEditando')
                                <p class="error">{{ $message }}</p>
                            @enderror
                        </div>
                    @elseif ($puedeEditar)
                        <button type="button" class="nombre" title="Cambiar el nombre" wire:click="editarSubtarea({{ $item->id }})">{{ $item->titulo }}</button>
                    @else
                        <span class="nombre">{{ $item->titulo }}</span>
                    @endif

                    @if ($puedeEditar)
                        <x-filament::icon-button icon="heroicon-o-trash" color="gray" size="sm"
                            wire:click="eliminarSubtarea({{ $item->id }})" label="Eliminar «{{ $item->titulo }}»" />
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($puedeEditar)
        <form wire:submit="crearSubtarea" class="nueva" x-data>
            <x-filament::icon icon="heroicon-m-plus" class="size-5 shrink-0" />
            <input type="text" wire:model="titulo" class="escribir" placeholder="Añadir una subtarea" aria-label="Nueva subtarea">
            <x-filament::button type="submit" size="sm" color="gray" x-show="$wire.titulo" x-cloak>Añadir</x-filament::button>
        </form>
        @error('titulo')
            <p class="error">{{ $message }}</p>
        @enderror
    @endif

    @php
        $ayuda = match (true) {
            $puedeEditar && $roadmapItem->estado === \App\Enums\Estado::Completado => 'Si añades una, la tarea se vuelve a abrir.',
            $this->totalSubtareas > 0 => null,
            $puedeEditar => 'Divide la tarea en pasos: al marcarlos, el progreso se pone solo.',
            default => 'Esta tarea no tiene subtareas.',
        };
    @endphp
    @if ($ayuda)
        <p class="suave mt-2">{{ $ayuda }}</p>
    @endif
</section>
