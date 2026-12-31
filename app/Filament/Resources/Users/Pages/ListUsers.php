<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Support\ListaVacia;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function getTabs(): array
    {
        return [
            'practicantes' => Tab::make('Practicantes')
                ->modifyQueryUsing(fn (Builder $query) => $query->practicantes()),

            'pendientes' => Tab::make('Por aprobar')
                ->badge(fn () => UserResource::getNavigationBadge())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->pendientes()),

            'administradores' => Tab::make('Administradores')
                ->modifyQueryUsing(fn (Builder $query) => $query->role('admin')),
        ];
    }

    public function table(Table $table): Table
    {
        return ListaVacia::en(parent::table($table),
            icono: 'heroicon-o-users',
            titulo: fn () => $this->activeTab === 'pendientes'
                ? 'No queda ninguna cuenta por aprobar'
                : 'Todavía no hay nadie',
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
