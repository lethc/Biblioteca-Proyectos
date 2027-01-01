<?php

namespace App\Filament\Resources\Practicantes\Pages;

use App\Enums\Estado;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Resources\Practicantes\PracticanteResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Proyecto;
use App\Models\RoadmapItem;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Con quién trabajo, qué sabe cada uno y en qué está.
 */
class ListPracticantes extends Page
{
    protected static string $resource = PracticanteResource::class;

    protected static ?string $title = 'Compañeros';

    protected string $view = 'filament.pages.companeros';

    public function mount(): void
    {
        // Los enlaces guardados de cuando el administrador también entraba por aquí.
        if (Auth::user()->hasRole('admin')) {
            $this->redirect(UserResource::getUrl('index'));
        }
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function verTareaAction(): Action
    {
        return VerTareaAction::make('verTarea')
            ->record(fn (array $arguments) => RoadmapItem::findOrFail($arguments['tarea'] ?? null));
    }

    protected function getViewData(): array
    {
        $yo = Auth::user();

        $personas = PracticanteResource::getEloquentQuery()
            ->whereKeyNot($yo->id)
            ->with([
                'grupo',
                'tecnologias' => fn ($query) => $query->orderBy('nombre'),
                'tareas' => fn ($query) => $query
                    ->whereIn('estado', [Estado::EnProgreso, Estado::Pendiente])
                    ->porUrgencia()
                    ->with('proyecto'),
            ])
            ->orderBy('name')
            ->get();

        [$delGrupo, $deFuera] = $personas->partition(
            fn (User $persona) => $yo->grupo_id && $persona->grupo_id === $yo->grupo_id,
        );

        return [
            'grupo' => $yo->grupo,
            'delGrupo' => $delGrupo,
            'deFuera' => $deFuera,
            'enComun' => Proyecto::abiertos()
                ->dondeParticipa($yo)
                ->with('miembros')
                ->orderBy('nombre')
                ->get(),
        ];
    }
}
