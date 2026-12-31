<?php

namespace App\Livewire;

use App\Models\RoadmapItem;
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

        $this->recargarChecklist();
    }

    protected function recargarChecklist(): void
    {
        $this->roadmapItem->refresh()->load([
            'checklistItems' => fn ($query) => $query
                ->orderBy('completado')
                ->orderBy('orden'),
        ]);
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

        $this->recargarChecklist();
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

    public function getPorcentajeProperty(): int
    {
        if ($this->totalSubtareas === 0) {
            return 0;
        }

        return (int) round(
            ($this->subtareasCompletadas / $this->totalSubtareas) * 100
        );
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

        $this->recargarChecklist();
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

        $this->recargarChecklist();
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

    public function render()
    {
        return view('livewire.checklist-manager', [
            'puedeEditar' => Auth::user()->can('update', $this->roadmapItem),
        ]);
    }
}
