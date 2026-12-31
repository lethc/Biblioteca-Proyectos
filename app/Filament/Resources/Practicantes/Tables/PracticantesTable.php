<?php

namespace App\Filament\Resources\Practicantes\Tables;

use App\Filament\Resources\Users\Tables\UsersTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PracticantesTable
{
    public static function configure(Table $table): Table
    {
        $sinGrupo = blank(Auth::user()->grupo_id);

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('grupo')->whereKeyNot(Auth::id()))
            ->defaultSort('name')
            ->columns(UsersTable::columnas('Compañero'))
            ->emptyStateHeading($sinGrupo ? 'Todavía no perteneces a un grupo' : 'Todavía no tienes compañeros')
            ->emptyStateDescription($sinGrupo
                ? 'Cuando un administrador te asigne a un grupo, aquí aparecerán tus compañeros.'
                : 'De momento solo estás tú en el grupo.')
            ->emptyStateIcon('heroicon-o-user-group');
    }
}
