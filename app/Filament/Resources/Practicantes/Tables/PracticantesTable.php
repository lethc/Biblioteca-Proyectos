<?php

namespace App\Filament\Resources\Practicantes\Tables;

use App\Filament\Resources\Users\Tables\UsersTable;
use App\Support\ListaVacia;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PracticantesTable
{
    public static function configure(Table $table): Table
    {
        $sinGrupo = blank(Auth::user()->grupo_id);

        return ListaVacia::en($table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('grupo')->whereKeyNot(Auth::id()))
            ->defaultSort('name')
            ->columns(UsersTable::columnas('Compañero')),
            icono: 'heroicon-o-user-group',
            titulo: $sinGrupo ? 'Todavía no perteneces a un grupo' : 'Todavía no tienes compañeros',
            descripcion: $sinGrupo
                ? 'Cuando un administrador te asigne a un grupo, aquí aparecerán tus compañeros.'
                : 'De momento solo estás tú en el grupo.',
        );
    }
}
