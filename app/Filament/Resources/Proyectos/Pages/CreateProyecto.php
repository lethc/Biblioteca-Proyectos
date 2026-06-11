<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateProyecto extends CreateRecord
{
    protected static string $resource = ProyectoResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! Auth::user()->hasRole('admin')) {

            $data['user_id'] = Auth::id();

            $data['tipo'] = 'individual';
        }

        return $data;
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
