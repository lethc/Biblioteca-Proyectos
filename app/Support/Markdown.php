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

    /**
     * El HTML con un ancla en cada título, y los apartados para hacer un índice.
     *
     * Las anclas se ponen después de limpiar y con un prefijo: así el texto no
     * puede quedarse con el nombre de otra parte de la página.
     *
     * @return array{HtmlString, array<string, string>}
     */
    public static function conIndice(?string $markdown): array
    {
        $apartados = [];
        $usadas = [];

        $limpio = (string) self::render($markdown);
        $html = preg_replace_callback('~<h([2-4])\b([^>]*)>(.*?)</h\1>~s', function (array $titulo) use (&$apartados, &$usadas) {
            [$todo, $nivel, $atributos, $contenido] = $titulo;
            $texto = trim(html_entity_decode(strip_tags($contenido), ENT_QUOTES | ENT_HTML5));

            if ($texto === '') {
                return $todo;
            }

            // Como en GitHub, para que sirvan los índices escritos a mano: «[Pasos](#pasos)».
            $ancla = 'apartado-'.str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\s_-]/u', '', Str::lower($texto)));
            $repetida = $usadas[$ancla] ?? 0;
            $usadas[$ancla] = $repetida + 1;
            $ancla .= $repetida ? "-{$repetida}" : '';

            if ($nivel === '2') {
                $apartados[$ancla] = $texto;
            }

            return "<h{$nivel} id=\"".e($ancla)."\"{$atributos}>{$contenido}</h{$nivel}>";
        }, $limpio) ?? $limpio;

        return [new HtmlString(str_replace('href="#', 'href="#apartado-', $html)), $apartados];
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
