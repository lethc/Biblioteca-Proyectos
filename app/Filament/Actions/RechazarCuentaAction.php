<?php

namespace App\Filament\Actions;

use App\Models\User;
use Filament\Actions\Action;
use Livewire\Component;

/**
 * Elimina la cuenta de alguien que no tiene que entrar. Solo si no ha trabajado aquí:
 * a quien se le retiró el acceso también está por aprobar, y con su cuenta se irían sus proyectos.
 */
class RechazarCuentaAction
{
    public static function make(): Action
    {
        return Action::make('rechazar')
            ->label('Rechazar')
            ->color('gray')
            // Sin la cuenta, que ya no existe, se vuelve a comprobar después de rechazarla.
            ->visible(fn (?User $record) => $record?->sePuedeRechazar() ?? false)
            ->authorize('delete')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-user-minus')
            ->modalIconColor('danger')
            ->modalHeading(fn (?User $record) => "¿Rechazar a {$record?->name}?")
            ->modalDescription('Se eliminará su cuenta. Si fue un error, puede volver a registrarse.')
            ->modalSubmitAction(fn (Action $action) => $action->label('Rechazar')->color('danger'))
            ->action(fn (User $record) => $record->delete())
            ->after(fn (Component $livewire) => $livewire->dispatch('refresh-sidebar'))
            ->successNotificationTitle('Cuenta rechazada');
    }
}
