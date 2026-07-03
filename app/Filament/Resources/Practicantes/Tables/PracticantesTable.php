<?php

namespace App\Filament\Resources\Practicantes\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PracticantesTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->modifyQueryUsing(function ($query) {

                if (auth()->user()?->hasRole('admin')) {
                    return;
                }

                $query->whereKeyNot(auth()->id());

            })
            ->columns([

                ViewColumn::make('practicante')
                    ->label(
                        auth()->user()?->hasRole('admin')
                            ? 'Practicante'
                            : 'Compañero'
                    )
                    ->view('filament.tables.columns.practicante'),

                ViewColumn::make('telefono')
                    ->label('WhatsApp')
                    ->view('filament.tables.columns.whatsapp-button'),

                ViewColumn::make('grupo')
                    ->label('Grupo')
                    ->view('filament.tables.columns.grupo-badge'),

                TextColumn::make('total_proyectos')
                    ->label('Proyectos')
                    ->state(fn ($record) => $record->totalProyectos())
                    ->description(fn ($record) => $record->totalProyectos() === 0

                            ? null

                            : $record->proyectosComoResponsable().'R · '
                                .$record->proyectosComoMiembro().'M'
                    )
                    ->badge()
                    ->color('success'),

                TextColumn::make('perfil')
                    ->label('Perfil')
                    ->state(fn ($record) => $record->porcentajePerfil().'%')
                    ->badge()
                    ->color(fn ($record) => match (true) {
                        $record->porcentajePerfil() >= 80 => 'success',
                        $record->porcentajePerfil() >= 50 => 'warning',
                        default => 'danger',
                    })
                    ->tooltip(function ($record) {
                        $faltantes = $record->camposPerfilPendientes();
                        if (empty($faltantes)) {
                            return '✓ Perfil completo';
                        }

                        return "Falta completar:\n\n• ".implode("\n• ", $faltantes);
                    }),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->since()
                    ->tooltip(
                        fn ($record) => $record->created_at->format('d/m/Y H:i')
                    ),

            ])
            ->filters([

                SelectFilter::make('grupo')
                    ->label('Grupo')
                    ->relationship('grupo', 'nombre'),

            ])

            ->recordActions([

                // ViewAction::make(),

                /* EditAction::make(), */

            ])
            ->emptyStateHeading(function () {

                $user = auth()->user();

                if (blank($user->grupo_id)) {
                    return 'Todavía no perteneces a un grupo';
                }

                return 'Todavía no tienes compañeros';
            })
            ->emptyStateDescription(function () {

                $user = auth()->user();

                if (blank($user->grupo_id)) {
                    return 'Cuando un administrador te asigne a un grupo, aquí aparecerán tus compañeros.';
                }

                return 'Actualmente eres el único practicante del grupo.';
            })
            ->emptyStateIcon('heroicon-o-user-group');

    }
}
