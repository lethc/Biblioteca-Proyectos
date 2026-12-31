<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Resources\Proyectos\Schemas\ProyectoEditForm;
use App\Models\ProyectoTecnologiaArea;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditProyecto extends EditRecord
{
    protected static string $resource = ProyectoResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['frontend_tecnologias'] =
            $this->record
                ->frontendTecnologias()
                ->pluck('tecnologias.id')
                ->toArray();

        $data['backend_tecnologias'] =
            $this->record
                ->backendTecnologias()
                ->pluck('tecnologias.id')
                ->toArray();

        $data['database_tecnologias'] =
            $this->record
                ->databaseTecnologias()
                ->pluck('tecnologias.id')
                ->toArray();

        $data['infraestructura_tecnologias'] =
            $this->record
                ->infraestructuraTecnologias()
                ->pluck('tecnologias.id')
                ->toArray();

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        return ProyectoEditForm::configure($schema);
    }

    protected function afterSave(): void
    {
        $this->record->quitarResponsableDeMiembros();

        ProyectoTecnologiaArea::where(
            'proyecto_id',
            $this->record->id
        )->delete();

        foreach (
            $this->data['frontend_tecnologias'] ?? [] as $tecnologiaId
        ) {
            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'frontend',
            ]);
        }

        foreach (
            $this->data['backend_tecnologias'] ?? [] as $tecnologiaId
        ) {
            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'backend',
            ]);
        }

        foreach (
            $this->data['database_tecnologias'] ?? [] as $tecnologiaId
        ) {
            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'database',
            ]);
        }

        foreach (
            $this->data['infraestructura_tecnologias'] ?? [] as $tecnologiaId
        ) {
            ProyectoTecnologiaArea::create([
                'proyecto_id' => $this->record->id,
                'tecnologia_id' => $tecnologiaId,
                'area' => 'infraestructura',
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')
                ->label('Proyectos')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(
                    ProyectoResource::getUrl('index')
                ),

            Action::make('vista')
                ->label('Ver')
                ->url(
                    fn () => ProyectoResource::getUrl(
                        'vista',
                        ['record' => $this->record]
                    )
                )
                ->icon('heroicon-o-eye'),

            DeleteAction::make(),

        ];
    }
}
