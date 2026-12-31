<?php

namespace App\Filament\Resources\Practicantes;

use App\Filament\Resources\Practicantes\Pages\ListPracticantes;
use App\Filament\Resources\Practicantes\Pages\ViewPracticante;
use App\Filament\Resources\Practicantes\Tables\PracticantesTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * «Compañeros»: lo que un practicante ve de los demás de su grupo, sin poder cambiarlo.
 * El administrador tiene a todos en «Usuarios».
 */
class PracticanteResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|\UnitEnum|null $navigationGroup = 'Organización';

    protected static ?string $navigationLabel = 'Compañeros';

    protected static ?string $modelLabel = 'compañero';

    protected static ?string $pluralModelLabel = 'compañeros';

    protected static ?string $recordTitleAttribute = 'name';

    public static function shouldRegisterNavigation(): bool
    {
        return ! Auth::user()?->hasRole('admin');
    }

    /** Si no, cada persona saldría dos veces en el buscador del administrador. */
    public static function canGloballySearch(): bool
    {
        return ! Auth::user()?->hasRole('admin') && parent::canGloballySearch();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return PracticantesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPracticantes::route('/'),
            'view' => ViewPracticante::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        return parent::getEloquentQuery()
            ->practicantes()
            // Quien todavía no tiene grupo no tiene compañeros.
            ->unless($user?->hasRole('admin'), fn (Builder $query) => $query
                ->whereNotNull('grupo_id')
                ->where('grupo_id', $user?->grupo_id));
    }
}
