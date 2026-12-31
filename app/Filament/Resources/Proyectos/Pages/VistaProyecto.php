<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Support\FilamentUrl;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;

class VistaProyecto extends Page
{
    use InteractsWithRecord;

    protected static string $resource = ProyectoResource::class;

    protected string $view = 'filament.resources.proyectos.pages.vista-proyecto';

    // variable para controlar la pestaña activa
    public string $tab = 'proyecto';

    #[Locked]
    public string $volverA = '';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->volverA = FilamentUrl::volver(FilamentUrl::anterior(ProyectoResource::getUrl('index')));
    }

    public function getTitle(): string
    {
        return $this->record->nombre;
    }

    public function getBreadcrumb(): string
    {
        return 'vista';
    }

    protected function getHeaderActions(): array
    {
        return [

            Action::make('volver')

                ->label('Volver')

                ->icon('heroicon-o-arrow-left')
                ->url($this->volverA)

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

        ];
    }
}
