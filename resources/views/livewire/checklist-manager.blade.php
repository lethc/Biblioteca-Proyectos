<div class="space-y-2">
    <div class="space-y-2">

        <div class="flex items-center justify-between text-sm">

            <span class="text-gray-500">
                {{ $this->subtareasCompletadas }}
                de
                {{ $this->totalSubtareas }}
                completadas
            </span>

            <span class="font-medium">
                {{ $this->porcentaje }}%
            </span>

        </div>

        <div class="h-2 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-800">

            <div class="h-full bg-primary-500 transition-all duration-300" style="width: {{ $this->porcentaje }}%"></div>

        </div>

    </div>
    @if ($puedeEditar)
    <form wire:submit="crearSubtarea" class="flex gap-2">

        <input type="text" wire:model.live="titulo" placeholder="Nueva subtarea..."
            class="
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

            Crear

        </button>

    </form>
    @endif

    @error('titulo')
        <div class="text-sm text-danger-600">

            {{ $message }}

        </div>
    @enderror

    <div @if ($puedeEditar) id="checklist-sortable" @endif>

        @forelse ($roadmapItem->checklistItems as $item)
            <div wire:key="checklist-item-{{ $item->id }}"
                data-id="{{ $item->id }}"
                class="
                    flex
                    items-center
                    justify-between
                    rounded-lg
                    border
                    border-gray-900
                    dark:border-gray-800
                    px-4
                    py-3
            ">

                <div class="flex items-center justify-between w-full">

                    <div class="flex items-center gap-3">

                        <input type="checkbox" wire:key="checkbox-{{ $item->id }}"
                            wire:change="toggleChecklist({{ $item->id }})" @checked($item->completado) @disabled(! $puedeEditar)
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
                        text-gray-400
                        hover:bg-danger-50
                        hover:text-danger-600
                        dark:hover:bg-danger-950
                    "
                        title="Eliminar subtarea">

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
            ">

                No existen subtareas todavía.

            </div>
        @endforelse
    </div>

</div>
