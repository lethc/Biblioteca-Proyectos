<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;

class VistaProyecto extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProyectoResource::class;

    protected string $view = 'filament.resources.proyectos.pages.vista-proyecto';

    // variable para controlar la pestaña activa
    public string $tab = 'proyecto';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return $this->record->nombre;
    }

    public function getBreadcrumb(): string
    {
        return 'vista';
    }

    protected function backUrl(): string
    {
        return request()->query('from')
            ?? url()->previous()
            ?? ProyectoResource::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')

                ->label('Volver')

                ->icon('heroicon-o-arrow-left')
                // ->url(url()->previous())
                ->url($this->backUrl())

                ->color('gray'),

            Action::make('editar')

                ->label('Editar')

                ->authorize(fn () => Auth::user()->can('update', $this->record))

                ->icon('heroicon-o-pencil-square')

                ->url(
                    ProyectoResource::getUrl(
                        'edit',
                        ['record' => $this->record]
                    )
                ),

            // Action::make('gantt')
            //
            //     ->label('Gantt')
            //
            //     ->icon('heroicon-o-chart-bar')
            //
            //     ->color('warning')
            //
            //     ->url(
            //         ProyectoResource::getUrl(
            //             'gantt',
            //             ['record' => $this->record]
            //         )
            //     ),

        ];
    }
}
