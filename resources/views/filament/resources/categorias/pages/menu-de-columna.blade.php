<x-filament::dropdown.list.item icon="heroicon-o-pencil" x-on:click="close" wire:click="mountAction('editar', { categoria: {{ $columna->id }} })">Editar</x-filament::dropdown.list.item>
<x-filament::dropdown.list.item icon="heroicon-o-trash" x-on:click="close" wire:click="mountAction('eliminar', { categoria: {{ $columna->id }} })">Eliminar</x-filament::dropdown.list.item>
