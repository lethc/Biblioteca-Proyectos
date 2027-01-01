<?php

namespace App\Filament\Actions;

use App\Models\Grupo;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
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
    public static function varias(): Action
    {
        $pendientes = fn () => User::pendientes()->orderBy('name')->pluck('name', 'id');

        return self::configurar(Action::make('aprobarVarias'))
            ->label('Aprobar varias')
            ->authorize(fn () => Auth::user()->hasRole('admin'))
            ->modalHeading('Aprobar varias cuentas')
            ->modalDescription('Podrán entrar al panel desde ese momento.')
            ->fillForm(fn () => ['personas' => $pendientes()->keys()->all()])
            ->schema(fn () => [
                CheckboxList::make('personas')
                    ->label('Cuentas')
                    ->options($pendientes)
                    ->bulkToggleable()
                    ->required(),
                self::grupo(),
            ])
            ->action(fn (array $data) => User::findMany($data['personas'])->each->aprobar($data['grupo_id']))
            ->successNotificationTitle('Cuentas aprobadas');
    }

    private static function grupo(): Select
    {
        return Select::make('grupo_id')
            ->label('Grupo')
            ->options(fn () => Grupo::orderBy('nombre')->pluck('nombre', 'id'))
            ->placeholder('Sin grupo por ahora')
            ->helperText('Verá como compañeros a los demás del grupo.')
            ->searchable()
            ->preload();
    }

    private static function configurar(Action $action): Action
    {
        return $action
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->modalDescription('Podrá entrar al panel desde ese momento.')
            ->modalWidth('md')
            ->modalSubmitActionLabel('Aprobar')
            ->schema([self::grupo()])
            // El número de cuentas por aprobar del menú se cuenta otra vez.
            ->after(fn (Component $livewire) => $livewire->dispatch('refresh-sidebar'));
    }
}
