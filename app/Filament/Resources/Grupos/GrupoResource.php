<?php

namespace App\Filament\Resources\Grupos;

use App\Filament\Resources\Grupos\Pages\ListGrupos;
use App\Models\Grupo;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class GrupoResource extends Resource
{
    protected static ?string $model = Grupo::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static string|\UnitEnum|null $navigationGroup =
        'Organización';

    public static function shouldRegisterNavigation(): bool
    {
        return Auth::user()?->hasRole('admin') ?? false;
    }

    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return self::getUrl('index', ['grupo' => $record->getKey()]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('nombre')
                ->label('Nombre')
                ->placeholder('Desarrollo web')
                ->required()
                ->maxLength(255),

            Textarea::make('descripcion')
                ->label('Descripción')
                ->placeholder('A qué se dedica')
                ->rows(2),

            ColorPicker::make('color')
                ->label('Color')
                ->hexColor()
                ->required()
                ->default(fn () => Grupo::colorLibre()),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGrupos::route('/'),
        ];
    }
}
