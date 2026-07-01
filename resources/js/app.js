console.log("APP JS CARGADO");

import Sortable from "sortablejs";

window.Sortable = Sortable;

console.log("Sortable:", Sortable);


import Sortable from "sortablejs";

window.Sortable = Sortable;

document.addEventListener("livewire:init", () => {

    function iniciarSortable() {

        const lista = document.getElementById("checklist-sortable");

        if (!lista) {
            return;
        }

        if (lista.sortableInstance) {
            lista.sortableInstance.destroy();
        }

        lista.sortableInstance = Sortable.create(lista, {

            animation: 150,

            onEnd(event) {
                console.log("Elemento movido");
            },

        });

    }

    iniciarSortable();

    Livewire.hook("morph.updated", () => {
        iniciarSortable();
    });

});
