<x-pagina-de-error codigo="503" titulo="Estamos actualizando la biblioteca">
    Vuelve en unos minutos: tus proyectos y tus tareas siguen guardados.

    <x-slot:accion>
        <a class="boton" href="{{ request()->fullUrl() }}">Comprobar de nuevo</a>
    </x-slot:accion>
</x-pagina-de-error>
