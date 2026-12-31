<x-layouts::app title="Inicio">
    <div class="flex h-full w-full flex-1 items-center justify-center">
        <div class="max-w-md space-y-4 text-center">
            @if (auth()->user()->estaAprobado())
                <flux:heading size="xl">Hola, {{ auth()->user()->name }}</flux:heading>

                <flux:text>Tus proyectos y tareas están en el panel.</flux:text>

                <flux:button variant="primary" :href="route('filament.admin.pages.dashboard')">
                    Ir al panel
                </flux:button>
            @else
                <flux:heading size="xl">Tu cuenta está pendiente de aprobación</flux:heading>

                <flux:text>
                    Un administrador tiene que confirmarla. Cuando lo haga, podrás entrar al panel con tu correo y tu
                    contraseña.
                </flux:text>

                <flux:button :href="route('dashboard')">Comprobar de nuevo</flux:button>
            @endif
        </div>
    </div>
</x-layouts::app>
