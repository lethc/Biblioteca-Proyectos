<?php

namespace App\Filament\Widgets;

use App\Filament\Actions\AprobarCuentaAction;
use App\Models\User;
use App\Support\ListaVacia;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Quién espera para entrar. Si no espera nadie, no ocupa sitio en el Escritorio.
 */
class CuentasPorAprobar extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return Auth::user()?->hasRole('admin') && User::pendientes()->exists();
    }

    public function table(Table $table): Table
    {
        return ListaVacia::en($table
            ->modelLabel('cuenta')
            ->pluralModelLabel('cuentas')
            ->query(fn (): Builder => User::query()->pendientes()->oldest())
            ->heading('Cuentas por aprobar')
            ->paginated(fn () => User::pendientes()->count() > 10)
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre'),

                TextColumn::make('email')
                    ->label('Correo'),

                TextColumn::make('created_at')
                    ->label('Se registró')
                    ->since(),
            ])
            ->recordActions([AprobarCuentaAction::make()])
            ->toolbarActions([AprobarCuentaAction::varias()]),
            icono: 'heroicon-o-check-circle',
            titulo: 'No queda ninguna cuenta por aprobar',
        );
    }
}
