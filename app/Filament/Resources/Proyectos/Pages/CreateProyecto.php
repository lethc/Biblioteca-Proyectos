<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\ProyectoImagen;
use App\Models\ProyectoTecnologiaArea;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateProyecto extends CreateRecord
{
    protected static string $resource = ProyectoResource::class;

    protected array $frontendTecnologias = [];

    protected array $backendTecnologias = [];

    protected array $databaseTecnologias = [];

    protected array $infraestructuraTecnologias = [];

    protected array $imagenesTemporales = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->imagenesTemporales =
            $data['imagenes_temporales'] ?? [];

        $this->frontendTecnologias =
            $data['frontend_tecnologias'] ?? [];

        $this->backendTecnologias =
            $data['backend_tecnologias'] ?? [];

        $this->databaseTecnologias =
            $data['database_tecnologias'] ?? [];

        $this->infraestructuraTecnologias =
            $data['infraestructura_tecnologias'] ?? [];

        unset($data['imagenes_temporales']);

        unset($data['frontend_tecnologias']);

        unset($data['backend_tecnologias']);

        unset($data['database_tecnologias']);

        unset($data['infraestructura_tecnologias']);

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

        foreach ($this->frontendTecnologias as $tecnologiaId) {

            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'frontend',
            ]);
        }

        foreach ($this->backendTecnologias as $tecnologiaId) {

            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'backend',
            ]);
        }

        foreach ($this->databaseTecnologias as $tecnologiaId) {

            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'database',
            ]);
        }

        foreach ($this->infraestructuraTecnologias as $tecnologiaId) {

            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'infraestructura',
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
