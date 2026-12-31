<?php

namespace App\Filament\Resources\Proyectos;

use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
use App\Filament\Resources\Proyectos\Pages\DocumentacionProyecto;
use App\Filament\Resources\Proyectos\Pages\EditProyecto;
use App\Filament\Resources\Proyectos\Pages\GanttProyecto;
use App\Filament\Resources\Proyectos\Pages\ListProyectos;
use App\Filament\Resources\Proyectos\Pages\RoadmapProyecto;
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
        // return [
        //     RelationManagers\RoadmapItemsRelationManager::class,
        // ];
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProyectos::route('/'),
            'create' => CreateProyecto::route('/create'),
            'edit' => EditProyecto::route('/{record}/edit'),
            'documentacion' => DocumentacionProyecto::route('/{record}/documentacion'),
            'gantt' => GanttProyecto::route('/{record}/gantt'),
            'roadmap' => RoadmapProyecto::route('/{record}/roadmap'),
            'vista' => VistaProyecto::route('/{record}/vista'),
        ];
    }
}
