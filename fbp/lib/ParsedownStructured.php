<?php

include_once(dirname(__FILE__) . "/../lib_ext/markdown/Parsedown.php");

class ParsedownStructured extends Parsedown
{
    public function parseToArray($text)
    {
        $this->DefinitionData = array();

        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim($text, "\n");
        $lines = explode("\n", $text);

        $this->parsedElements = [];
        parent::lines($lines);  // reuse the existing lines logic

        return $this->parsedElements;
    }

    protected $parsedElements = [];

    protected function element(array $Element)
    {
        $type = $Element['name'];
        $Element = $this->handle($Element);
        $content = $this->plainText($Element);

        switch ($type) {
            case 'p':
                $this->parsedElements[] = ['type' => 'paragraph', 'text' => $this->flatten($content)];
                break;
            case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
                $this->parsedElements[] = [
                    'type' => 'heading',
                    'level' => (int) substr($type, 1),
                    'text' => $this->flatten($content)
                ];
                break;
            case 'ul': case 'ol':
                $items = [];
                foreach ($Element['elements'] ?? [] as $li) {
                    $items[] = $this->plainText($li);
                }
                $this->parsedElements[] = [
                    'type' => 'list',
                    'ordered' => $type === 'ol',
                    'items' => $items
                ];
                break;
            case 'blockquote':
                $this->parsedElements[] = [
                    'type' => 'blockquote',
                    'text' => is_array($content) ? implode("\n", $content) : $content
                ];
                break;
            case 'code':
                $this->parsedElements[] = [
                    'type' => 'inline_code',
                    'text' => $content
                ];
                break;
            case 'pre':
                if (isset($Element['element']) && ($Element['element']['name'] ?? '') === 'code') {
                    $content = $Element['element'];
                    $this->parsedElements[] = [
                        'type' => 'code_block',
                        'text' => $content['text'],
                        'language' => isset($content['attributes']['class']) ? str_replace('language-', '', $content['attributes']['class']) : null
                    ];
                }
                break;
            case 'hr':
                $this->parsedElements[] = ['type' => 'horizontal_rule'];
                break;
            case 'table':
                $table = ['type' => 'table', 'header' => [], 'rows' => []];
                $thead = $Element['elements'][0]['elements'][0]['elements'];
                foreach ($thead as $cell) {
                    $table['header'][] = $this->plainText($cell);
                }
                foreach ($Element['elements'][1]['elements'] as $row) {
                    $rowData = [];
                    foreach ($row['elements'] as $cell) {
                        $rowData[] = $this->plainText($cell);
                    }
                    $table['rows'][] = $rowData;
                }
                $this->parsedElements[] = $table;
                break;
            default:
                // fallback to original behavior for anything unhandled
                return parent::element($Element);
        }

        return ''; // no HTML output
    }

    private function plainText(array $element): string
    {
        $renderer = new class extends Parsedown {
            public function renderElement(array $element, array $definitions): string {
                $this->DefinitionData = $definitions;
                return $this->element($element);
            }
        };
        $renderer->setSafeMode(true);
        $html = $renderer->renderElement($element, $this->DefinitionData);
        $html = preg_replace('/<br\s*\/?\s*>/i', "\n", $html);
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function flatten($text)
    {
        if (is_array($text)) {
            return implode("", array_map(function($t) {
                return is_array($t) ? $this->flatten($t) : $t;
            }, $text));
        }
        return $text;
    }
}
