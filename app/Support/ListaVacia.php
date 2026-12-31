<?php

namespace App\Support;

use Closure;
use Filament\Actions\Action;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

/**
 * Lo que dice una lista sin filas. No es lo mismo que no haya nada
 * a que la búsqueda o los filtros lo estén ocultando.
 */
class ListaVacia
{
    /**
     * @param  ?Closure(): bool  $hayAlgo  Para las listas que se abren ya filtradas: si queda algo por enseñar.
     */
    public static function en(
        Table $table,
        string $icono,
        string|Closure $titulo,
        string|Closure|null $descripcion = null,
        ?Closure $hayAlgo = null,
    ): Table {
        $oculto = fn (): bool => ($table->getLivewire()->hasTableSearch() || $table->isFiltered())
            && (! $hayAlgo || $hayAlgo());

        return $table
            ->emptyStateIcon(fn () => $oculto() ? 'heroicon-o-magnifying-glass' : $icono)
            ->emptyStateHeading(fn () => $oculto() ? 'No hay resultados' : value($titulo))
            ->emptyStateDescription(fn () => $oculto()
                ? 'Prueba con otras palabras o quita los filtros.'
                : value($descripcion))
            ->emptyStateActions([
                Action::make('verTodo')
                    ->label('Quitar la búsqueda y los filtros')
                    ->color('gray')
                    ->visible($oculto)
                    ->action(fn (HasTable $livewire) => $livewire->removeTableFilters()),
            ]);
    }
}
