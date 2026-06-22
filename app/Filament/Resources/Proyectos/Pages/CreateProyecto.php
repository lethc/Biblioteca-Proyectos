<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\ProyectoImagen;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateProyecto extends CreateRecord
{
    protected static string $resource = ProyectoResource::class;

    protected array $imagenesTemporales = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->imagenesTemporales =
            $data['imagenes_temporales'] ?? [];

        unset($data['imagenes_temporales']);

        if (! Auth::user()->hasRole('admin')) {
            $responsable = Auth::id();
            $data['user_id'] = $responsable;
            $data['frontend_responsable_id'] = $responsable;
            $data['backend_responsable_id'] = $responsable;
            $data['database_responsable_id'] = $responsable;
            $data['infra_responsable_id'] = $responsable;
            $data['tipo'] = 'individual';
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        foreach ($this->imagenesTemporales as $index => $ruta) {
            ProyectoImagen::create([
                'proyecto_id' => $this->record->id,
                'ruta' => $ruta,
                'orden' => $index,
            ]);
        }
    }

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return ProyectoResource::getUrl(
            'vista',
            ['record' => $this->record]
        );
    }
}
