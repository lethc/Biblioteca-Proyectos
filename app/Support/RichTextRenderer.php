<?php

namespace App\Support;

class RichTextRenderer
{
    public static function render(?string $json): string
    {
        $document = json_decode($json ?? '', true);

        if (! isset($document['content'])) {
            return '';
        }

        ob_start();

        foreach ($document['content'] as $block) {

            static::renderBlock($block);

        }

        return ob_get_clean();
    }

    public static function isEmpty(?string $json): bool
    {
        $html = self::render($json);

        return blank(trim(strip_tags($html)));
    }

    protected static function renderBlock(array $block): void
    {
        switch ($block['type']) {

            case 'paragraph':

                echo '<p class="mb-4 leading-7 text-gray-200">';

                static::renderInline($block['content'] ?? []);

                echo '</p>';

                break;

            case 'bulletList':

                echo '<ul class="mb-4 list-disc space-y-2 pl-6">';

                foreach ($block['content'] ?? [] as $item) {

                    echo '<li class="text-gray-200">';

                    static::renderInline($item['content'][0]['content'] ?? []);

                    echo '</li>';
                }

                echo '</ul>';

                break;
        }
    }

    protected static function renderInline(array $nodes): void
    {
        foreach ($nodes as $node) {

            $text = e($node['text'] ?? '');

            foreach ($node['marks'] ?? [] as $mark) {

                switch ($mark['type']) {

                    case 'bold':
                        $text = "<strong>{$text}</strong>";
                        break;

                    case 'italic':
                        $text = "<em>{$text}</em>";
                        break;

                    case 'underline':
                        $text = "<u>{$text}</u>";
                        break;

                    case 'strike':
                        $text = "<del>{$text}</del>";
                        break;

                    case 'code':
                        $text = "<code>{$text}</code>";
                        break;
                }
            }

            echo $text;
        }
    }
}
