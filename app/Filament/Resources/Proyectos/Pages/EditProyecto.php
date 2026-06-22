<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Filament\Resources\Proyectos\Schemas\ProyectoEditForm;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;

class EditProyecto extends EditRecord
{
    protected static string $resource = ProyectoResource::class;

    public function form(Schema $schema): Schema
    {
        return ProyectoEditForm::configure($schema);
    }

    protected function getHeaderActions(): array
    {
        return [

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
