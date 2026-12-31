<?php

namespace App\Filament\Resources\Practicantes;

use App\Filament\Resources\Practicantes\Pages\CreatePracticante;
use App\Filament\Resources\Practicantes\Pages\EditPracticante;
use App\Filament\Resources\Practicantes\Pages\ListPracticantes;
use App\Filament\Resources\Practicantes\Pages\ViewPracticante;
use App\Filament\Resources\Practicantes\Schemas\PracticanteForm;
use App\Filament\Resources\Practicantes\Schemas\PracticanteInfolist;
use App\Filament\Resources\Practicantes\Tables\PracticantesTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PracticanteResource extends Resource
{
    protected static ?string $model = User::class;

    public static function getNavigationLabel(): string
    {
        return auth()->user()?->hasRole('admin')
            ? 'Practicantes'
            : 'Compañeros';
    }

    public static function getModelLabel(): string
    {
        return auth()->user()?->hasRole('admin')
            ? 'Practicante'
            : 'Compañero';
    }

    public static function getPluralModelLabel(): string
    {
        return auth()->user()?->hasRole('admin')
            ? 'Practicantes'
            : 'Compañeros';
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->hasRole('admin');
    }

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedAcademicCap;

    protected static string|\UnitEnum|null $navigationGroup =
        'Organización';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return PracticanteForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PracticanteInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PracticantesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPracticantes::route('/'),
            'create' => CreatePracticante::route('/create'),
            'view' => ViewPracticante::route('/{record}'),
            'edit' => EditPracticante::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->role('practicante')
            ->whereNotNull('aprobado_at');

        // El administrador ve a todos
        if (Auth::user()?->hasRole('admin')) {
            return $query;
        }

        // Si el practicante todavía no pertenece a un grupo,
        // no mostramos ningún compañero.
        if (blank(Auth::user()->grupo_id)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('grupo_id', Auth::user()->grupo_id);
    }
}
