<x-filament::dropdown.list.item icon="heroicon-o-user-plus" x-on:click="close" wire:click="mountAction('anadir', { grupo: {{ $columna->id }} })">Añadir a alguien</x-filament::dropdown.list.item>
<x-filament::dropdown.list.item icon="heroicon-o-pencil" tag="a" :href="\App\Filament\Resources\Grupos\GrupoResource::getUrl('edit', ['record' => $columna])">Editar</x-filament::dropdown.list.item>
