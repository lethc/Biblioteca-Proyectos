<x-filament-panels::page>

    <div
        class="bg-zinc-900 rounded-xl p-6 overflow-x-auto border border-zinc-800"
    >

        <h2
            class="text-xl font-bold mb-6 text-black"
        >
            Roadmap del Proyecto
        </h2>

        <div
            id="gantt"
            class="w-full"
            style="min-height: 500px;"
        ></div>

    </div>

    {{-- Frappe Gantt CDN --}}
    <script src="https://unpkg.com/frappe-gantt/dist/frappe-gantt.umd.js"></script>

    <link
        rel="stylesheet"
        href="https://unpkg.com/frappe-gantt/dist/frappe-gantt.css"
    >

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const tasks = @json($this->tasks)

            console.log(tasks)

            new Gantt('#gantt', tasks, {

                view_mode: 'Week',

                language: 'es',
                bar_height: 32,

                padding: 18,

            })

        })

    </script>

</x-filament-panels::page>

<style>

/* Contenedor */
.gantt-container {
    /* background: #27272a; */
    background: #fafafa;
    border-radius: 12px;
    padding: 12px;
}

/* Fondo general SVG */
.gantt svg {
    background: #18181b !important;
}

/* Header superior */
.gantt .grid-header {
    fill: #18181b !important;
}

/* Líneas verticales */
.gantt .tick {
    stroke: #27272a !important;
}

/* Líneas horizontales */
.gantt .row-line {
    stroke: #27272a !important;
}

/* Textos superiores */
.gantt .upper-text {
    fill: #f4f4f5 !important;
    font-weight: 600;
}

/* Textos inferiores */
.gantt .lower-text {
    fill: #a1a1aa !important;
}

/* Etiquetas tareas */
.gantt .bar-label {
    fill: #fafafa !important;
    font-weight: 500;
}

/* Barra principal */
.gantt .bar {
    fill: #f59e0b !important;
}

/* Progreso */
.gantt .bar-progress {
    fill: #22c55e !important;
}

/* Today highlight */
.gantt .today-highlight {
    fill: #27272a !important;
}

/* Popup */
.popup-wrapper {
    /* background: #27272a !important; */
    color: #f4f4f5 !important;
    border: 1px solid #3f3f46 !important;
    border-radius: 10px !important;
}

</style>
