<?php

namespace App\Support;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Support\Str;

/**
 * Muestra los textos del perfil, que se guardan como el JSON del editor.
 */
class RichTextRenderer
{
    public static function render(?string $json): string
    {
        $document = json_decode($json ?? '', true);

        if (! isset($document['content'])) {
            return '';
        }

        // Muestra todo lo que permite el editor y limpia el HTML.
        return RichContentRenderer::make($document)->toHtml();
    }

    /** El principio del texto, sin formato, para una lista. */
    public static function resumen(?string $json, int $letras = 160): string
    {
        // Sin el espacio, el final de un párrafo se pegaría al principio del siguiente.
        $html = preg_replace('/<\/(p|li|h\d)>/', ' $0', self::render($json));

        return Str::limit(Str::squish(html_entity_decode(strip_tags($html))), $letras);
    }

    public static function isEmpty(?string $json): bool
    {
        return blank(trim(strip_tags(self::render($json))));
    }
}
