<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Convierte en HTML el Markdown que escriben los usuarios.
 *
 * Admite el HTML habitual de un README de GitHub, pero sin estilos ni clases:
 * con ellos una página podría tapar o imitar partes del panel.
 */
class Markdown
{
    public static function render(?string $markdown): HtmlString
    {
        return new HtmlString(self::limpiador()->sanitize(
            Str::markdown($markdown ?? '', ['allow_unsafe_links' => false]),
        ));
    }

    private static function limpiador(): HtmlSanitizer
    {
        return new HtmlSanitizer(
            (new HtmlSanitizerConfig)
                ->allowSafeElements()
                ->dropAttribute('style', '*')
                ->dropAttribute('class', '*')
                ->dropAttribute('id', '*')
                ->allowRelativeLinks()
                ->allowRelativeMedias()
                ->allowLinkSchemes(['http', 'https', 'mailto'])
                ->allowMediaSchemes(['http', 'https'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                // Las casillas de «- [x]», que solo se pueden mirar.
                ->allowElement('input', ['checked'])
                ->forceAttribute('input', 'type', 'checkbox')
                ->forceAttribute('input', 'disabled', '')
                // Sin límite propio: lo pone el formulario, y aquí recortaría el texto sin avisar.
                ->withMaxInputLength(-1),
        );
    }
}
