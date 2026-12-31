<?php

namespace App\Filament\Pages;

use App\Enums\Estado;
use App\Enums\Plazo;
use App\Filament\Actions\NuevaTareaAction;
use App\Filament\Actions\VerTareaAction;
use App\Filament\Columns\EntregaColumn;
use App\Filament\Widgets\TiempoPorPersona;
use App\Models\Grupo;
use App\Models\RoadmapItem;
use App\Models\User;
use App\Support\ListaVacia;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * En qué está cada practicante, por grupo.
 */
class Seguimiento extends Page implements HasTable
{
    use InteractsWithTable;

    /** En la dirección, para que los gráficos del Escritorio abran la lista ya filtrada. */
    #[Url(as: 'filters')]
    public ?array $tableFilters = null;

    protected string $view = 'filament.pages.seguimiento';

    protected static ?string $title = 'Seguimiento';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Trabajo';

    protected static ?int $navigationSort = 10;

    public function getSubheading(): ?string
    {
        return match (true) {
            Auth::user()->hasRole('admin') => 'Las tareas de todos los grupos.',
            blank(Auth::user()->grupo_id) => 'Tus tareas. Cuando tengas grupo, también verás las de tus compañeros.',
            default => 'Tus tareas y las de tu grupo.',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            NuevaTareaAction::make()->successRedirectUrl(static::getUrl()),
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [TiempoPorPersona::class];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }

    public function table(Table $table): Table
    {
        $esAdmin = Auth::user()->hasRole('admin');

        return ListaVacia::en($table
            ->modelLabel('tarea')
            ->pluralModelLabel('tareas')
            ->query(
                RoadmapItem::query()
                    ->visiblesPara(Auth::user())
                    ->with(['proyecto', 'responsable.grupo', 'cambiosEstado'])
            )
            ->heading('Tareas')
            ->defaultSort(fn (Builder $query) => $query->porUrgencia())
            ->columns([
                TextColumn::make('titulo')
                    ->label('Tarea')
                    ->description(fn (RoadmapItem $record) => $record->proyecto->nombre)
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('responsable.name')
                    ->label('Responsable')
                    ->placeholder('Sin asignar')
                    ->searchable(),

                TextColumn::make('estado')
                    ->badge(),

                TextColumn::make('progreso')
                    ->suffix('%')
                    ->sortable(),

                EntregaColumn::make(),

                TextColumn::make('previsto')
                    ->label('Previsto')
                    ->state(fn (RoadmapItem $record) => self::dias($record->diasPrevistos()))
                    ->placeholder('—'),

                TextColumn::make('real')
                    ->label('Real')
                    ->state(fn (RoadmapItem $record) => self::dias($record->diasReales()))
                    ->placeholder('—'),
            ])
            ->groups([
                Group::make('responsable.grupo.nombre')
                    ->label('Grupo')
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(fn (RoadmapItem $record) => $record->responsable?->grupo?->nombre ?? 'Sin grupo')
                    ->collapsible(),

                Group::make('responsable.name')
                    ->label('Practicante')
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(fn (RoadmapItem $record) => $record->responsable?->name ?? 'Sin asignar')
                    ->collapsible(),
            ])
            ->defaultGroup($esAdmin ? 'responsable.grupo.nombre' : 'responsable.name')
            ->filters([
                SelectFilter::make('estado')
                    ->options(Estado::class)
                    ->multiple()
                    ->default(array_column(Estado::abiertos(), 'value')),

                SelectFilter::make('grupo')
                    ->options(fn () => Grupo::orderBy('nombre')->pluck('nombre', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn (Builder $query, $grupo) => $query->whereRelation('responsable', 'grupo_id', $grupo),
                    ))
                    ->visible($esAdmin),

                SelectFilter::make('responsable_id')
                    ->label('Practicante')
                    ->options(fn () => User::whereIn('id', RoadmapItem::visiblesPara(Auth::user())->select('responsable_id'))
                        ->orderBy('name')
                        ->pluck('name', 'id'))
                    ->searchable(),

                SelectFilter::make('entrega')
                    ->options(Plazo::class)
                    ->query(fn (Builder $query, array $data) => $query->when(
                        Plazo::tryFrom($data['value'] ?? ''),
                        fn (Builder $query, Plazo $plazo) => $query->conPlazo($plazo),
                    )),
            ])
            ->recordAction('view')
            ->recordActions([VerTareaAction::make()]),
            icono: 'heroicon-o-clipboard-document-check',
            titulo: 'Todavía no hay tareas',
            descripcion: 'Aquí saldrá en qué está cada uno, con sus fechas.',
            hayAlgo: fn () => RoadmapItem::visiblesPara(Auth::user())->exists(),
        );
    }

    private static function dias(?int $dias): ?string
    {
        return $dias === null ? null : trans_choice('{1} 1 día|[0,*] :count días', $dias);
    }
}
