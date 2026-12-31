<div class="space-y-3">
    @if ($this->totalSubtareas)
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ $this->subtareasCompletadas }} de {{ $this->totalSubtareas }} hechas
        </p>
    @endif

    @if ($puedeEditar)
    <form wire:submit="crearSubtarea" class="flex gap-2">

        <input type="text" wire:model="titulo" placeholder="Nueva subtarea..." aria-label="Nueva subtarea"
            class="
            min-w-0
            flex-1
            rounded-lg
            border
            border-gray-300
            dark:border-gray-700
            bg-transparent
            px-3
            py-2
            text-sm
        ">

        <button type="submit"
            class="
            rounded-lg
            bg-primary-600
            px-4
            py-2
            text-sm
            text-white
        ">

            Añadir

        </button>

    </form>
    @endif

    @error('titulo')
        <div class="text-sm text-danger-600">

            {{ $message }}

        </div>
    @enderror

    <div class="space-y-2">

        @forelse ($roadmapItem->checklistItems as $item)
            <div wire:key="checklist-item-{{ $item->id }}"
                data-id="{{ $item->id }}"
                class="
                    flex
                    items-center
                    justify-between
                    rounded-lg
                    border
                    border-gray-200
                    dark:border-gray-800
                    px-4
                    py-3
            ">

                <div class="flex items-center justify-between w-full">

                    <div class="flex items-center gap-3">

                        <input type="checkbox" wire:key="checkbox-{{ $item->id }}"
                            wire:change="toggleChecklist({{ $item->id }})" @checked($item->completado) @disabled(! $puedeEditar)
                            aria-label="Hecha: {{ $item->titulo }}"
                            class="rounded border-gray-300">

                        @if ($subtareaEditando === $item->id)
                            <input type="text" wire:model.live="tituloEditando"
                                wire:keydown.enter.prevent="guardarEdicion" wire:keydown.escape="cancelarEdicion"
                                wire:blur="guardarEdicion" autofocus
                                class="
                                rounded-md
                                border
                                border-primary-500
                                bg-transparent
                                px-2
                                py-1
                                text-sm
                                w-full
                            ">
                        @else
                            <button type="button" wire:click="editarSubtarea({{ $item->id }})" class="text-left" @disabled(! $puedeEditar)>
                                <span @class([
                                    'line-through text-gray-500' => $item->completado,
                                ])>
                                    {{ $item->titulo }}
                                </span>
                            </button>
                        @endif

                    </div>

                    @if ($puedeEditar)
                    <button type="button" wire:click="eliminarSubtarea({{ $item->id }})"
                        class="
                        rounded-md
                        p-2
                        text-gray-500
                        dark:text-gray-400
                        hover:bg-danger-50
                        hover:text-danger-600
                        dark:hover:bg-danger-950
                    "
                        title="Eliminar subtarea" aria-label="Eliminar «{{ $item->titulo }}»">

                        <x-filament::icon icon="heroicon-m-trash" class="h-4 w-4" />

                    </button>
                    @endif

                </div>

            </div>

        @empty

            <div
                class="
                rounded-lg
                border
                border-dashed
                border-gray-300
                dark:border-gray-700
                p-6
                text-center
                text-sm
                text-gray-500
                dark:text-gray-400
            ">

                {{ $puedeEditar ? 'Divide la tarea en pasos: al marcarlos, el progreso se actualiza solo.' : 'Esta tarea no tiene subtareas.' }}

            </div>
        @endforelse
    </div>

</div>
