<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateProyecto extends CreateRecord
{
    protected static string $resource = ProyectoResource::class;

    protected static ?string $title = 'Crear proyecto';

    protected static bool $canCreateAnother = false;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! Auth::user()->hasRole('admin')) {
            $data['user_id'] = Auth::id();
        }

        // Mientras el equipo no se reparta las áreas, todas son del responsable.
        foreach (['frontend', 'backend', 'database', 'infra'] as $area) {
            $data["{$area}_responsable_id"] = $data['user_id'];
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->quitarResponsableDeMiembros();
    }

    protected function getCreatedNotification(): ?Notification
    {
        return parent::getCreatedNotification()
            ?->title('Proyecto creado')
            ->body('Añade el objetivo, los enlaces y las tecnologías cuando los tengas.')
            ->actions([
                Action::make('completar')
                    ->label('Completar la ficha')
                    ->url(ProyectoResource::getUrl('edit', ['record' => $this->record])),
            ]);
    }

    protected function getRedirectUrl(): string
    {
        return ProyectoResource::getUrl('vista', ['record' => $this->record]);
    }
}
