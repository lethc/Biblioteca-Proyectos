import Gantt from 'frappe-gantt';

import '../css/gantt.css';

// La librería pinta los textos como HTML: sin esto, el título de una tarea
// podría ejecutar código en el navegador de quien abra el proyecto.
const escapar = (texto) => {
    const nodo = document.createElement('div');
    nodo.textContent = texto ?? '';
    return nodo.innerHTML;
};

const contenedor = document.getElementById('gantt');

if (contenedor) {
    const tareas = JSON.parse(contenedor.dataset.tareas).map((tarea) => ({
        ...tarea,
        name: escapar(tarea.name),
    }));

    new Gantt(contenedor, tareas, {
        language: 'es',
        view_mode: 'Week',
        scroll_to: 'start',
        readonly: true,
        today_button: false,
        bar_height: 32,
        popup: ({ task, set_title, set_subtitle, set_details }) => {
            set_title(task.name);
            set_subtitle(escapar(`${task.estado} · ${task.responsable}`));
            set_details([
                `Previsto: ${task.previsto}`,
                `Real: ${task.real}`,
                `Progreso: ${task.progress}%`,
            ].map(escapar).join('<br>'));
        },
    });

    // Se abre con el día de hoy en el centro, o en la primera tarea si hoy queda fuera.
    const calendario = contenedor.querySelector('.gantt-container');

    // La librería no cuenta con la barra de desplazamiento, que taparía la última tarea.
    calendario.style.height = `${calendario.offsetHeight * 2 - calendario.clientHeight}px`;

    const barras = [...contenedor.querySelectorAll('.bar-wrapper .bar')].map((barra) => ({
        inicio: barra.getX(),
        fin: barra.getEndX(),
    }));
    const inicio = Math.min(...barras.map((barra) => barra.inicio)) - 40;
    const fin = Math.max(...barras.map((barra) => barra.fin));
    const hoy = parseFloat(contenedor.querySelector('.current-highlight')?.style.left);

    calendario.scrollLeft = hoy <= fin ? Math.max(inicio, hoy - calendario.clientWidth / 2) : inicio;
}
