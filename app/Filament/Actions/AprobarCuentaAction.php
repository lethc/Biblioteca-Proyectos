<?php

namespace App\Filament\Actions;

use App\Models\Grupo;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Da acceso a una cuenta nueva y, de paso, la mete en su grupo:
 * sin grupo, el practicante entra y no ve a nadie en «Compañeros».
 */
class AprobarCuentaAction
{
    public static function make(): Action
    {
        return self::configurar(Action::make('aprobar'))
            ->label('Aprobar')
            ->visible(fn (User $record) => ! $record->estaAprobado())
            ->authorize('update')
            ->modalHeading(fn (User $record) => "Aprobar a {$record->name}")
            ->fillForm(fn (User $record) => ['grupo_id' => $record->grupo_id])
            ->action(fn (User $record, array $data) => $record->aprobar($data['grupo_id']))
            ->successNotificationTitle('Cuenta aprobada');
    }

    /**
     * Para aprobar de una vez a todos los de un mismo grupo.
     */
    public static function varias(): BulkAction
    {
        return self::configurar(BulkAction::make('aprobarVarias'))
            ->label('Aprobar las elegidas')
            ->authorize(fn () => Auth::user()->hasRole('admin'))
            ->modalHeading('Aprobar las cuentas elegidas')
            ->action(fn (Collection $records, array $data) => $records->each->aprobar($data['grupo_id']))
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Cuentas aprobadas');
    }

    private static function configurar(Action $action): Action
    {
        return $action
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->modalDescription('Podrá entrar al panel desde ese momento.')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Aprobar')
            ->schema([
                Select::make('grupo_id')
                    ->label('Grupo')
                    ->options(fn () => Grupo::orderBy('nombre')->pluck('nombre', 'id'))
                    ->placeholder('Sin grupo por ahora')
                    ->helperText('Verá como compañeros a los demás del grupo.')
                    ->searchable()
                    ->preload(),
            ])
            // El número de cuentas por aprobar del menú se cuenta otra vez.
            ->after(fn (Component $livewire) => $livewire->dispatch('refresh-sidebar'));
    }
}
