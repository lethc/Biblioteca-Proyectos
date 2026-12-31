<?php

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Actions\AprobarCuentaAction;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table

            ->columns([

                ViewColumn::make('practicante')
                    ->label('Usuario')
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

                AprobarCuentaAction::make(),

                EditAction::make(),

                ActionGroup::make([
                    Action::make('cambiarRol')
                        ->label('Cambiar rol')
                        ->icon('heroicon-o-key')
                        ->hidden(fn (User $record) => $record->is(Auth::user()))
                        ->fillForm(fn (User $record) => [
                            'rol' => $record->roles->first()?->name,
                        ])
                        ->schema([
                            Select::make('rol')
                                ->label('Rol')
                                ->options([
                                    'practicante' => 'Practicante',
                                    'admin' => 'Administrador',
                                ])
                                ->helperText('Un administrador puede ver, editar y borrar todo.')
                                ->selectablePlaceholder(false)
                                ->required(),
                        ])
                        ->action(function (User $record, array $data) {
                            $record->syncRoles($data['rol']);

                            // Dejar de ser administrador no quita el acceso.
                            $record->forceFill([
                                'aprobado_at' => $record->aprobado_at ?? now(),
                            ])->save();
                        })
                        ->successNotificationTitle('Rol actualizado'),

                    Action::make('retirarAcceso')
                        ->label('Retirar acceso')
                        ->icon('heroicon-o-no-symbol')
                        ->color('danger')
                        ->visible(fn (User $record) => $record->estaAprobado() && ! $record->hasRole('admin'))
                        ->requiresConfirmation()
                        ->modalDescription('No podrá entrar al panel hasta que lo apruebes otra vez. Sus proyectos se conservan.')
                        ->action(fn (User $record) => $record->forceFill([
                            'aprobado_at' => null,
                        ])->save())
                        ->after(fn (ListUsers $livewire) => $livewire->dispatch('refresh-sidebar'))
                        ->successNotificationTitle('Acceso retirado'),
                ]),

            ])
            ->toolbarActions([
                AprobarCuentaAction::varias()
                    ->visible(fn (ListUsers $livewire) => $livewire->activeTab === 'pendientes'),
            ]);

    }
}
