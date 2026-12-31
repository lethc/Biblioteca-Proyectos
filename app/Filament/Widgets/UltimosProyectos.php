<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Proyecto;
use App\Support\ListaVacia;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class UltimosProyectos extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    public function table(Table $table): Table
    {
        return ListaVacia::en($table
            ->query(fn (): Builder => Proyecto::query()->with('usuario')->latest()->latest('id')->limit(5))
            ->heading('Últimos proyectos')
            ->paginated(false)
            ->columns([
                TextColumn::make('nombre')
                    ->label('Proyecto'),

                TextColumn::make('usuario.name')
                    ->label('Responsable'),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->since(),
            ])
            ->recordUrl(fn (Proyecto $record) => ProyectoResource::getUrl('vista', ['record' => $record]))
            ->headerActions([
                Action::make('todos')
                    ->label('Ver todos')
                    ->link()
                    ->url(ProyectoResource::getUrl('index')),
            ]),
            icono: 'heroicon-o-folder',
            titulo: 'Todavía no hay proyectos',
        );
    }
}
