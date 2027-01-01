<?php

namespace App\Filament\Resources\Categorias;

use App\Filament\Resources\Categorias\Pages\ListCategorias;
use App\Models\Categoria;
use BackedEnum;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class CategoriaResource extends Resource
{
    protected static ?string $model = Categoria::class;

    protected static ?string $modelLabel = 'categoría';

    protected static ?string $pluralModelLabel = 'categorías';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Organización';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('nombre')
                    ->label('Nombre')
                    ->required()
                    ->unique()
                    ->maxLength(60),

                TextInput::make('descripcion')
                    ->label('Descripción')
                    ->placeholder('Para qué clase de proyectos es')
                    ->maxLength(255),

                ColorPicker::make('color')
                    ->label('Color')
                    ->default(fn () => Categoria::colorLibre())
                    ->hexColor()
                    ->required(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategorias::route('/'),
        ];
    }
}
