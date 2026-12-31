<?php

namespace App\Filament\Resources\Proyectos\Tables;

use App\Enums\Estado;
use App\Filament\Resources\Proyectos\ProyectoResource;
use App\Models\Grupo;
use App\Models\Proyecto;
use App\Models\Tecnologia;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Colors\Color;
use Filament\Tables\Columns\Layout\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class ProyectosTable
{
    public static function configure(Table $table): Table
    {
        $enGaleria = $table->getLivewire()->enGaleria();

        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['categoria', 'usuario'])
                ->when($enGaleria, fn (Builder $query) => $query
                    ->with(['imagenes', 'tecnologias', 'roadmapItems:id,proyecto_id,estado,progreso,fecha_fin'])
                    ->withCount('miembros')))
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Buscar proyectos')
            ->contentGrid($enGaleria ? ['md' => 2, 'xl' => 3] : null)
            ->paginationPageOptions([12, 24, 48])
            ->defaultPaginationPageOption(12)
            ->columns($enGaleria ? self::galeria() : [

                TextColumn::make('nombre')
                    ->label('Proyecto')
                    ->description(fn (Proyecto $record) => str($record->descripcion)->limit(80))
                    ->wrap()
                    ->searchable(['nombre', 'descripcion'])
                    ->sortable(),

                TextColumn::make('categoria.nombre')
                    ->label('Categoría')
                    ->badge()
                    ->color(fn (Proyecto $record) => Color::hex($record->categoria->color))
                    ->placeholder('Sin categoría'),

                TextColumn::make('usuario.name')
                    ->label('Responsable')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('miembros_count')
                    ->label('Equipo')
                    ->counts('miembros')
                    ->badge()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('fecha_inicio')
                    ->label('Inicio')
                    ->date('d/m/y')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('fecha_fin')
                    ->label('Entrega')
                    ->date('d/m/y')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->since()
                    ->tooltip(
                        fn ($record) => $record->created_at->format('d/m/Y H:i')
                    )
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

            ])

            ->filters([
                SelectFilter::make('categoria')
                    ->label('Categoría')
                    ->relationship('categoria', 'nombre', hasEmptyOption: true)
                    ->emptyRelationshipOptionLabel('Sin categoría')
                    ->multiple()
                    ->preload(),

                SelectFilter::make('tecnologia')
                    ->label('Tecnología')
                    ->options(fn () => Tecnologia::whereHas('proyectos')->orderBy('nombre')->pluck('nombre', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['values'],
                        fn (Builder $query, array $ids) => $query->whereHas(
                            'tecnologias',
                            fn (Builder $query) => $query->whereKey($ids),
                        ),
                    ))
                    ->multiple()
                    ->searchable(),

                SelectFilter::make('grupo')
                    ->label('Grupo')
                    ->options(fn () => Grupo::orderBy('nombre')->pluck('nombre', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn (Builder $query, $grupo) => $query->deGrupo($grupo),
                    )),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(Estado::class)
                    ->multiple(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 2, 'xl' => 4])
            ->deferFilters(false)
            ->emptyStateHeading(fn () => self::participaEnAlguno()
                ? 'No hay proyectos que mostrar'
                : 'Todavía no participas en ningún proyecto')
            ->emptyStateDescription(fn () => self::participaEnAlguno()
                ? 'Prueba a quitar algún filtro o a mirar en «Todos los proyectos».'
                : 'Crea el tuyo, o mira los de los demás en «Todos los proyectos».')
            ->recordUrl(
                fn ($record) => ProyectoResource::getUrl(
                    'vista',
                    ['record' => $record]
                )
            )
            ->recordActions([

                EditAction::make(),

            ])

            ->toolbarActions([
                Action::make('cambiarVista')
                    ->label($enGaleria ? 'Ver como tabla' : 'Ver como galería')
                    ->icon($enGaleria ? 'heroicon-o-table-cells' : 'heroicon-o-squares-2x2')
                    ->color('gray')
                    ->action('cambiarVista'),

                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * La tarjeta dibuja todos los datos: las columnas solo dicen por qué se busca y se ordena.
     */
    private static function galeria(): array
    {
        return [
            View::make('filament.tables.columns.tarjeta-proyecto')->components([
                TextColumn::make('nombre')
                    ->label('Proyecto')
                    ->searchable(['nombre', 'descripcion'])
                    ->sortable(),

                TextColumn::make('usuario.name')
                    ->label('Responsable')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('fecha_fin')
                    ->label('Entrega')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->sortable(),
            ]),
        ];
    }

    private static function participaEnAlguno(): bool
    {
        return Auth::user()->hasRole('admin') || Proyecto::dondeParticipa(Auth::user())->exists();
    }
}
