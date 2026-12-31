<?php

namespace App\Database;

use Illuminate\Database\Connectors\SQLiteConnector;
use Normalizer;
use PDO;

/**
 * SQLite distingue «gestion» de «gestión» al buscar. Aquí LIKE ignora las tildes y las mayúsculas.
 */
class ConectorSqlite extends SQLiteConnector
{
    public function connect(array $config): PDO
    {
        $pdo = parent::connect($config);

        // Desde PHP 8.4 la función está en la clase propia de SQLite.
        $crear = method_exists($pdo, 'createFunction') ? 'createFunction' : 'sqliteCreateFunction';

        // «a LIKE b» llama a like(b, a), y «a LIKE b ESCAPE c», a like(b, a, c).
        $pdo->{$crear}('like', self::coincide(...), 2);
        $pdo->{$crear}('like', self::coincide(...), 3);

        return $pdo;
    }

    public static function coincide(mixed $patron, mixed $texto, ?string $escape = null): ?bool
    {
        if ($patron === null || $texto === null) {
            return null;
        }

        $expresion = '';
        $literal = false;

        foreach (mb_str_split(self::sinTildes((string) $patron)) as $caracter) {
            if (! $literal && $caracter === $escape) {
                $literal = true;

                continue;
            }

            $expresion .= match (true) {
                $literal => preg_quote($caracter, '/'),
                $caracter === '%' => '.*',
                $caracter === '_' => '.',
                default => preg_quote($caracter, '/'),
            };
            $literal = false;
        }

        return preg_match("/^{$expresion}$/Dsu", self::sinTildes((string) $texto)) === 1;
    }

    private static function sinTildes(string $texto): string
    {
        if (preg_match('/[^\x00-\x7F]/', $texto) !== 1) {
            return strtolower($texto);
        }

        // Separa cada letra de su tilde y quita las tildes.
        $separado = Normalizer::normalize(mb_scrub($texto), Normalizer::FORM_D);

        return mb_strtolower(preg_replace('/\p{Mn}+/u', '', $separado));
    }
}
