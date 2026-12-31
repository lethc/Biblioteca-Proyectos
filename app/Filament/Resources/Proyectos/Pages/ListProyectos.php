<?php

namespace App\Filament\Resources\Proyectos\Pages;

use App\Filament\Resources\Proyectos\ProyectoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Session;

class ListProyectos extends ListRecords
{
    protected static string $resource = ProyectoResource::class;

    /** Se recuerda mientras dure la sesión. */
    #[Session]
    public string $vista = 'galeria';

    public function enGaleria(): bool
    {
        return $this->vista !== 'tabla';
    }

    public function cambiarVista(): void
    {
        $this->vista = $this->enGaleria() ? 'tabla' : 'galeria';

        // La tabla ya se había preparado con la vista anterior.
        $this->bootedInteractsWithTable();
    }

    /**
     * El administrador no participa en proyectos: ve directamente todos.
     */
    public function getTabs(): array
    {
        if (Auth::user()->hasRole('admin')) {
            return [];
        }

        return [
            'mios' => Tab::make('Mis proyectos')
                ->modifyQueryUsing(fn (Builder $query) => $query->dondeParticipa(Auth::user())),

            'todos' => Tab::make('Todos los proyectos'),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
