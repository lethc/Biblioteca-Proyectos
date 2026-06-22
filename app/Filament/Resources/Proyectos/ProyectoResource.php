<?php

namespace App\Filament\Resources\Proyectos;

use App\Filament\Resources\Proyectos\Pages\CreateProyecto;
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
use Illuminate\Support\Facades\Auth;

class ProyectoResource extends Resource
{
    protected static ?string $model = Proyecto::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedFolderOpen;

    protected static string|\UnitEnum|null $navigationGroup =
        'Trabajo';

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function getEloquentQuery(): Builder
    {
        $user = Auth::user();

        if ($user->hasRole('admin')) {

            return parent::getEloquentQuery();

        }

        return parent::getEloquentQuery()

            ->where(function ($query) use ($user) {

                $query->where('user_id', $user->id)

                    ->orWhereHas('miembros', function ($query) use ($user) {

                        $query->where('users.id', $user->id);

                    });

            });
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
            'gantt' => GanttProyecto::route('/{record}/gantt'),
            'roadmap' => RoadmapProyecto::route('/{record}/roadmap'),
            'vista' => VistaProyecto::route('/{record}/vista'),
        ];
    }
}
