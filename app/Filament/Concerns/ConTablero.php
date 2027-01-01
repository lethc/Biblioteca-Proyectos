<?php

namespace App\Filament\Concerns;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\On;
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

    /** Lo que se puede mover de una columna a otra. */
    abstract protected function tarjetas(): Builder;

    abstract protected function columnas(): Builder;

    /** El campo de cada tarjeta que dice en qué columna está. */
    abstract protected function campo(): string;

    /** @param  Collection<int, Model>  $tarjetas */
    abstract protected function colocar(Collection $tarjetas, ?int $columna): void;

    /**
     * Devuelve cada tarjeta a la columna de donde salió, salvo las que se han vuelto a mover después.
     *
     * @param  array<int, int|null>  $origenes  La columna de la que salió cada tarjeta.
     */
    #[On('deshacer-movimiento')]
    public function deshacer(array $origenes, ?int $destino = null): void
    {
        $columnas = $this->columnas()->findMany(array_filter($origenes, is_int(...)))->modelKeys();

        $tarjetas = $this->tarjetas()->findMany(array_keys($origenes))
            ->where($this->campo(), '===', $destino)
            ->filter(fn (Model $tarjeta) => $origenes[$tarjeta->getKey()] === null || in_array($origenes[$tarjeta->getKey()], $columnas, true))
            ->each(fn (Model $tarjeta) => Gate::authorize('update', $tarjeta));

        $tarjetas->groupBy(fn (Model $tarjeta) => $origenes[$tarjeta->getKey()] ?? '')
            ->each(fn (Collection $juntas, int|string $columna) => $this->colocar($juntas, $columna === '' ? null : $columna));

        $quedan = count($origenes) - $tarjetas->count();

        Notification::make()
            ->title($tarjetas->isEmpty() ? 'Ya no se puede deshacer' : 'Movimiento deshecho')
            ->body(match (true) {
                $quedan === 0 => null,
                $tarjetas->isEmpty() => 'Ha habido otros cambios después.',
                default => trans_choice('{1} Queda 1 sin devolver: ha|[2,*] Quedan :count sin devolver: han', $quedan).' cambiado después.',
            })
            ->status($quedan === 0 ? 'success' : 'warning')
            ->send();
    }

    /** @param  array<int, int|null>  $origenes */
    protected function avisarDelMovimiento(string $titulo, array $origenes, ?int $destino): void
    {
        Notification::make()
            ->title($titulo)
            ->success()
            // Más de lo normal, para que dé tiempo a deshacerlo.
            ->seconds(10)
            ->actions([
                Action::make('deshacer')
                    ->label('Deshacer')
                    ->dispatch('deshacer-movimiento', ['origenes' => $origenes, 'destino' => $destino])
                    ->close(),
            ])
            ->send();
    }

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
