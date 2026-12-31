<?php

namespace App\Filament\Widgets;

use App\Enums\Estado;
use App\Models\RoadmapItem;
use App\Models\User;
use App\Support\ListaVacia;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Se muestra en «Seguimiento». Cada practicante solo ve su propia fila:
 * la comparación entre personas es para el administrador.
 */
class TiempoPorPersona extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $esAdmin = Auth::user()->hasRole('admin');

        return ListaVacia::en($table
            ->query(
                fn (): Builder => User::query()
                    ->when(
                        $esAdmin,
                        fn (Builder $query) => $query->whereNotNull('aprobado_at')
                            ->where(fn (Builder $query) => $query->role('practicante')->orWhereHas('tareas')),
                        fn (Builder $query) => $query->whereKey(Auth::id()),
                    )
                    ->with(['grupo', 'tareas.cambiosEstado'])
            )
            ->heading($esAdmin ? 'Tiempo por persona' : 'Tu tiempo')
            ->description('Compara las tareas terminadas que tienen fechas previstas y reales. Son días de calendario y no cuentan las pausas.')
            ->defaultSort('name')
            ->paginated($esAdmin)
            ->columns([
                TextColumn::make('name')
                    ->label('Practicante')
                    ->description(fn (User $record) => $record->grupo?->nombre ?? 'Sin grupo')
                    ->searchable($esAdmin)
                    ->sortable($esAdmin),

                TextColumn::make('abiertas')
                    ->label('Abiertas')
                    ->state(fn (User $record) => $record->tareas->whereIn('estado', Estado::abiertos())->count()),

                TextColumn::make('atrasadas')
                    ->label('Atrasadas')
                    ->state(fn (User $record) => $record->tareas->filter(fn (RoadmapItem $tarea) => $tarea->estaAtrasada())->count())
                    ->color(fn (int $state) => $state > 0 ? 'danger' : null),

                TextColumn::make('terminadas')
                    ->label('Terminadas')
                    ->state(fn (User $record) => $record->tareas->where('estado', Estado::Completado)->count()),

                TextColumn::make('comparadas')
                    ->label('Comparadas')
                    ->state(fn (User $record) => $record->tiempos()['tareas']),

                TextColumn::make('previsto')
                    ->label('Previsto')
                    ->state(fn (User $record) => $record->tiempos()['tareas'] ? $record->tiempos()['previsto'].' d' : null)
                    ->placeholder('—'),

                TextColumn::make('real')
                    ->label('Real')
                    ->state(fn (User $record) => $record->tiempos()['tareas'] ? $record->tiempos()['real'].' d' : null)
                    ->placeholder('—'),

                TextColumn::make('diferencia')
                    ->label('Diferencia')
                    ->state(fn (User $record) => self::diferencia($record->tiempos()))
                    ->badge()
                    ->color(fn (string $state) => str_contains($state, 'más') ? 'warning' : 'success')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('grupo')
                    ->relationship('grupo', 'nombre')
                    ->visible($esAdmin),
            ]),
            icono: 'heroicon-o-clock',
            titulo: 'Todavía no hay practicantes',
        );
    }

    private static function diferencia(array $tiempos): ?string
    {
        $diferencia = $tiempos['real'] - $tiempos['previsto'];

        return match (true) {
            $tiempos['tareas'] === 0 => null,
            $diferencia > 0 => "{$diferencia} d más",
            $diferencia < 0 => abs($diferencia).' d menos',
            default => 'Según lo previsto',
        };
    }
}
