<?php

namespace App\Support;

use Filament\Forms\Components\RichEditor\RichContentRenderer;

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

    public static function isEmpty(?string $json): bool
    {
        return blank(trim(strip_tags(self::render($json))));
    }
}
