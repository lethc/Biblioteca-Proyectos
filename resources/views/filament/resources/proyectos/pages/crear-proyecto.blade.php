<x-filament-panels::page>
    <form id="form" wire:submit="create" class="hoja-de-proyecto crear-proyecto" x-data="{
        abiertos: { miembros: false },

        abrir(campo) {
            this.abiertos[campo] = true
            this.$nextTick(() => document.getElementById('form.' + campo)?.focus())
        },
    }">
        {{ $this->form }}

        <div class="pie">
            <p class="suave">El objetivo, las tecnologías y la documentación se añaden después, en la ficha.</p>
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Resources\Proyectos\ProyectoResource::getUrl()">Cancelar</x-filament::button>
            <x-filament::button type="submit" form="form" :key-bindings="['mod+s']">Crear proyecto</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
