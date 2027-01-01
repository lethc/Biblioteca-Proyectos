<form id="editar-perfil" wire:submit="save" wire:key="formulario-{{ $this->editando }}" class="formulario" aria-label="Editar {{ $que }}"
    {{-- Al primer campo vacío. El editor de texto tarda un momento en aparecer. --}}
    x-data x-init="setTimeout(() => {
        const campos = [...$el.querySelectorAll('input:not([type=file]), [contenteditable=true]')];
        (campos.find((campo) => campo.value === '') ?? campos[0])?.focus();
    }, 250)">
    {{ $this->form }}

    {{-- Con «form», el botón espera a que termine de subir la foto. --}}
    <div class="botones">
        <x-filament::button type="submit" form="editar-perfil">Guardar</x-filament::button>
        <x-filament::button color="gray" wire:click="cancelar">Cancelar</x-filament::button>
    </div>
</form>
