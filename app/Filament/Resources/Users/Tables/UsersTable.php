<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                ViewColumn::make('practicante')
                    ->label('Practicante')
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
            ->recordUrl(fn ($record) => UserResource::getUrl(
                'view',
                ['record' => $record]
            ))
            ->recordActions([

                // Action::make('ver')
                //     ->label('Ver')
                //     ->icon('heroicon-o-eye')
                //     ->url(
                //         fn ($record) => route(
                //             'filament.admin.resources.practicantes.view',
                //             ['record' => $record]
                //         )
                //     ),

                EditAction::make(),

            ]);

        // ->toolbarActions([
        //
        //     BulkActionGroup::make([
        //
        //         DeleteBulkAction::make(),
        //
        //     ]),
        //
        // ]);
    }
}
