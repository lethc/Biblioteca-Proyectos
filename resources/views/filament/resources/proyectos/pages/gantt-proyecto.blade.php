<x-filament-panels::page>

    <div
        class="fi-gantt-panel rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
    >

        <h2
            class="mb-6 text-xl font-bold text-gray-950 dark:text-white"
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

.fi-gantt-panel {
    --g-arrow-color: #4b5563;
    --g-bar-color: #f59e0b;
    --g-bar-border: #d97706;
    --g-tick-color-thick: #d1d5db;
    --g-tick-color: #e5e7eb;
    --g-actions-background: #f3f4f6;
    --g-border-color: #e5e7eb;
    --g-text-muted: #6b7280;
    --g-text-light: #ffffff;
    --g-text-dark: #111827;
    --g-progress-color: #22c55e;
    --g-handle-color: #374151;
    --g-weekend-label-color: #e5e7eb;
    --g-expected-progress: #fde68a;
    --g-header-background: #ffffff;
    --g-row-color: #fafafa;
    --g-row-border-color: #d1d5db;
    --g-today-highlight: #374151;
    --g-popup-actions: #f3f4f6;
    --g-weekend-highlight-color: #f3f4f6;
}

.dark .fi-gantt-panel {
    --g-arrow-color: #d4d4d8;
    --g-bar-color: #f59e0b;
    --g-bar-border: #fbbf24;
    --g-tick-color-thick: #52525b;
    --g-tick-color: #3f3f46;
    --g-actions-background: #27272a;
    --g-border-color: #3f3f46;
    --g-text-muted: #a1a1aa;
    --g-text-light: #18181b;
    --g-text-dark: #f4f4f5;
    --g-progress-color: #22c55e;
    --g-handle-color: #d4d4d8;
    --g-weekend-label-color: #3f3f46;
    --g-expected-progress: #854d0e;
    --g-header-background: #18181b;
    --g-row-color: #18181b;
    --g-row-border-color: #3f3f46;
    --g-today-highlight: #d4d4d8;
    --g-popup-actions: #27272a;
    --g-weekend-highlight-color: #27272a;
}

.fi-gantt-panel .gantt-container {
    background: var(--g-header-background);
    border: 1px solid var(--g-border-color);
    border-radius: 12px;
    padding: 12px;
}

.fi-gantt-panel .gantt svg {
    background: var(--g-row-color);
}

.fi-gantt-panel .gantt .bar-label {
    fill: #ffffff;
    font-weight: 600;
}

.fi-gantt-panel .gantt .bar-label.big {
    fill: var(--g-text-dark);
}

.fi-gantt-panel .gantt-container .popup-wrapper {
    border: 1px solid var(--g-border-color);
    border-radius: 10px;
}

</style>
