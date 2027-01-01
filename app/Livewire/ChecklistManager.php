<?php

namespace App\Livewire;

use App\Enums\Estado;
use App\Models\RoadmapItem;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ChecklistManager extends Component
{
    use AuthorizesRequests;

    public RoadmapItem $roadmapItem;

    public string $titulo = '';

    /* Editar subtarea */
    public ?int $subtareaEditando = null;

    public string $tituloEditando = '';

    public function mount(RoadmapItem $roadmapItem): void
    {
        $this->roadmapItem = $roadmapItem;
    }

    protected function recargarChecklist(): void
    {
        $this->roadmapItem->refresh();
    }

    /** Primero las que quedan por hacer. */
    protected function cargarSubtareas(): void
    {
        $this->roadmapItem->load([
            'checklistItems' => fn ($query) => $query
                ->reorder('completado')
                ->orderBy('orden'),
        ]);
    }

    /**
     * El progreso de la tarea sale de sus subtareas, y la ventana que las contiene lo muestra.
     */
    protected function actualizarTarea(bool $hayTrabajoNuevo = false): void
    {
        $antes = $this->roadmapItem->estado;

        $this->roadmapItem->contarSubtareas($hayTrabajoNuevo);

        if ($this->roadmapItem->estado !== $antes) {
            Notification::make()
                ->title($this->roadmapItem->estado === Estado::Completado
                    ? 'Tarea completada'
                    : 'La tarea está en progreso')
                ->success()
                ->send();
        }

        $this->recargarChecklist();
        $this->js('$wire.$parent?.$refresh()');
    }

    protected function siguienteOrden(bool $completado): int
    {
        return (
            $this->roadmapItem
                ->checklistItems()
                ->where('completado', $completado)
                ->max('orden') ?? 0
        ) + 1;
    }

    public function crearSubtarea(): void
    {
        $this->authorize('update', $this->roadmapItem);

        $this->validate([
            'titulo' => ['required', 'min:3'],
        ]);

        $this->roadmapItem
            ->checklistItems()
            ->create([
                'titulo' => $this->titulo,
                'orden' => (
                    $this->roadmapItem
                        ->checklistItems()
                        ->where('completado', false)
                        ->max('orden') ?? 0
                ) + 1,
            ]);

        $this->titulo = '';

        $this->actualizarTarea(hayTrabajoNuevo: true);
    }

    public function getTotalSubtareasProperty(): int
    {
        return $this->roadmapItem
            ->checklistItems
            ->count();
    }

    public function getSubtareasCompletadasProperty(): int
    {
        return $this->roadmapItem
            ->checklistItems
            ->where('completado', true)
            ->count();
    }

    public function toggleChecklist(int $itemId): void
    {
        $this->authorize('update', $this->roadmapItem);

        $item = $this->roadmapItem
            ->checklistItems()
            ->findOrFail($itemId);

        $nuevoEstado = ! $item->completado;

        $item->update([
            'completado' => $nuevoEstado,
            'orden' => $this->siguienteOrden($nuevoEstado),
        ]);

        $this->actualizarTarea(hayTrabajoNuevo: ! $nuevoEstado);
    }

    public function editarSubtarea(int $itemId): void
    {
        $this->authorize('update', $this->roadmapItem);

        $item = $this->roadmapItem
            ->checklistItems()
            ->findOrFail($itemId);

        $this->subtareaEditando = $item->id;

        $this->tituloEditando = $item->titulo;
    }

    public function guardarEdicion(): void
    {
        $this->authorize('update', $this->roadmapItem);

        if (! $this->subtareaEditando) {
            return;
        }

        $this->validate([
            'tituloEditando' => ['required', 'min:3'],
        ]);

        $this->roadmapItem
            ->checklistItems()
            ->findOrFail($this->subtareaEditando)
            ->update([
                'titulo' => $this->tituloEditando,
            ]);

        $this->recargarChecklist();

        $this->subtareaEditando = null;
        $this->tituloEditando = '';
    }

    public function cancelarEdicion(): void
    {
        $this->subtareaEditando = null;
        $this->tituloEditando = '';
    }

    public function eliminarSubtarea(int $itemId): void
    {
        $this->authorize('update', $this->roadmapItem);

        $this->roadmapItem
            ->checklistItems()
            ->findOrFail($itemId)
            ->delete();

        $this->actualizarTarea();
    }

    public function reordenarSubtareas(array $items): void
    {
        $this->authorize('update', $this->roadmapItem);

        foreach ($items as $index => $itemId) {

            $this->roadmapItem
                ->checklistItems()
                ->whereKey($itemId)
                ->update([
                    'orden' => $index + 1,
                ]);

        }

        $this->recargarChecklist();
    }

    protected function validationAttributes(): array
    {
        return ['titulo' => 'nombre', 'tituloEditando' => 'nombre'];
    }

    public function render()
    {
        // Entre una petición y otra, Livewire olvida en qué orden se cargaron.
        $this->cargarSubtareas();

        return view('livewire.checklist-manager', [
            'puedeEditar' => Auth::user()->can('update', $this->roadmapItem),
        ]);
    }
}
