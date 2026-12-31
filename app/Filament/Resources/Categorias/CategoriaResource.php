<?php

namespace App\Filament\Resources\Categorias;

use App\Filament\Resources\Categorias\Pages\ManageCategorias;
use App\Models\Categoria;
use App\Support\ListaVacia;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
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
                    ->maxLength(255),

                ColorPicker::make('color')
                    ->label('Color')
                    ->default('#0EA5E9')
                    ->hexColor()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return ListaVacia::en($table
            ->defaultSort('nombre')
            ->columns([
                TextColumn::make('nombre')
                    ->label('Categoría')
                    ->badge()
                    ->color(fn (Categoria $record) => Color::hex($record->color))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('descripcion')
                    ->label('Descripción')
                    ->placeholder('—')
                    ->wrap(),

                TextColumn::make('proyectos_count')
                    ->label('Proyectos')
                    ->counts('proyectos'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Editar')
                    ->modalHeading('Editar categoría'),

                DeleteAction::make()
                    ->label('Eliminar')
                    ->modalHeading(fn (Categoria $record) => "¿Eliminar «{$record->nombre}»?")
                    ->modalDescription('Los proyectos no se borran: se quedan sin categoría.')
                    ->modalSubmitActionLabel('Eliminar'),
            ]),
            icono: 'heroicon-o-tag',
            titulo: 'Todavía no hay categorías',
            descripcion: 'Crea la primera para poder clasificar los proyectos.',
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCategorias::route('/'),
        ];
    }
}
