<?php

namespace App\Filament\Resources\Proyectos;

use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Resources\Proyectos\Pages\VistaProyecto;
use App\Filament\Resources\Proyectos\Schemas\ProyectoForm;
use App\Filament\Resources\Proyectos\Tables\ProyectosTable;
use App\Models\Proyecto;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProyectoResource extends Resource
{
    protected static ?string $model = Proyecto::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedFolderOpen;

    protected static string|\UnitEnum|null $navigationGroup =
        'Trabajo';

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function getGloballySearchableAttributes(): array
    {
        return ['nombre', 'descripcion', 'usuario.name', 'categoria.nombre', 'paginas.titulo', 'paginas.contenido'];
    }

    public static function getGlobalSearchEloquentQuery(): Builder
    {
        return parent::getGlobalSearchEloquentQuery()->with(['usuario', 'categoria']);
    }

    public static function getGlobalSearchResultDetails(Model $record): array
    {
        return array_filter([
            'Responsable' => $record->usuario?->name,
            'Categoría' => $record->categoria?->nombre,
        ]);
    }

    /**
     * Todos pueden leer los proyectos: se abre la ficha, no la edición.
     */
    public static function getGlobalSearchResultUrl(Model $record): ?string
    {
        return static::getUrl('vista', ['record' => $record]);
    }

    /**
     * La pestaña del proyecto donde están sus tareas.
     */
    public static function hojaDeRuta(Proyecto|int $proyecto): string
    {
        return static::getUrl('vista', ['record' => $proyecto, 'tab' => 'roadmap']);
    }

    /** La lista con los proyectos de una categoría o, sin decir cuál, los que no tienen. */
    public static function deCategoria(?int $categoria): string
    {
        return static::getUrl('index', ['filters' => ['categoria' => ['values' => [$categoria ?? '__empty']]]]);
    }

    public static function form(Schema $schema): Schema
    {
        return ProyectoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProyectosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProyectos::route('/'),
            'create' => CreateProyecto::route('/create'),
            'edit' => EditProyecto::route('/{record}/edit'),
            'vista' => VistaProyecto::route('/{record}/vista'),
        ];
    }
}
