<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Livewire\Attributes\Session;

/**
 * Una página que se ve como lista o como un tablero con una columna por grupo o categoría.
 */
trait ConTablero
{
    /** Se recuerda mientras dure la sesión, en cada página por separado. */
    #[Session]
    public string $vista = 'lista';

    /**
     * Sin destino, lo elegido se queda sin columna.
     *
     * @param  array<int, int>  $elegidas
     */
    abstract public function moverVarias(array $elegidas, ?int $destino = null): void;

    public function enTablero(): bool
    {
        return $this->vista === 'tablero';
    }

    protected function cambiarVistaAction(): Action
    {
        return Action::make('cambiarVista')
            ->label(fn () => $this->enTablero() ? 'Ver como lista' : 'Ver como tablero')
            ->icon(fn () => $this->enTablero() ? 'heroicon-o-list-bullet' : 'heroicon-o-view-columns')
            ->color('gray')
            ->action(fn () => $this->vista = $this->enTablero() ? 'lista' : 'tablero');
    }
}
