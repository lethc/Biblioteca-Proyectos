<?php

namespace App\Filament\Concerns;

/**
 * Una lista a la izquierda y, al lado, la ficha de lo elegido.
 *
 * Sin elegir nada se enseña la primera ficha. En el móvil solo cabe una
 * de las dos cosas: primero la lista y, al elegir, la ficha.
 */
trait ConIndice
{
    /** Lo que no está colocado: sin grupo o sin categoría. */
    public const SUELTOS = 'ninguno';

    public mixed $elegido = null;

    /** Cómo se llama lo elegido en la dirección: /admin/grupos?grupo=3. */
    abstract protected static function enLaDireccion(): string;

    /** @return array<string, array<string, mixed>> */
    protected function queryStringConIndice(): array
    {
        return ['elegido' => ['as' => static::enLaDireccion(), 'history' => true]];
    }

    /**
     * La clave elegida, si sigue en la lista, o la primera.
     * Viene de la dirección, donde cualquiera puede escribir otra cosa.
     *
     * @param  array<int, int|string>  $claves
     * @return array{clave: ?string, abierta: bool}
     */
    protected function eleccion(array $claves): array
    {
        $claves = array_map(strval(...), array_values($claves));
        $abierta = is_scalar($this->elegido) && in_array((string) $this->elegido, $claves, true);

        return [
            'clave' => $abierta ? (string) $this->elegido : ($claves[0] ?? null),
            'abierta' => $abierta,
        ];
    }
}
