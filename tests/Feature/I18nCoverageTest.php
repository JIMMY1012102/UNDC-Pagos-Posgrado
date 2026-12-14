<?php

namespace Tests\Feature;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * T102: el diccionario ES/EN/PT de la tienda (public/js/undc-i18n.js) debe cubrir
 * todos los textos visibles escritos en las vistas Blade, para que no se escape
 * ninguna frase en español al cambiar a English o Português.
 */
class I18nCoverageTest extends TestCase
{
    /** Textos que no se traducen: nombres propios, dirección, siglas. */
    private const NO_TRANSLATE = [
        'Jr. San Agustín 124, San Vicente de Cañete',
        'tramite@undc.edu.pe',
        'UNDC',
        'MARKET',
        'UNDC Market',
        'OTIA',
        'DNI',
        'RUC 20491363402',
        'English',
        'Português',
    ];

    /** @return array<string, array{en: string, pt: string}> */
    private function dictionary(): array
    {
        $source = (string) file_get_contents(public_path('js/undc-i18n.js'));
        $pairs = [];

        foreach (preg_split('/\R/', $source) ?: [] as $line) {
            if (! preg_match('/^("(?:[^"\\\\]|\\\\.)*"):(\{"en":.*\}),?$/u', trim($line), $m)) {
                continue;
            }

            $key = json_decode($m[1], true);
            $value = json_decode($m[2], true);
            $this->assertIsString($key, 'Clave inválida en undc-i18n.js: '.$line);
            $this->assertIsArray($value, 'Entrada inválida en undc-i18n.js: '.$line);
            $pairs[$key] = $value;
        }

        return $pairs;
    }

    /** @return list<array{string, string, string}> */
    private function patterns(): array
    {
        $source = (string) file_get_contents(public_path('js/undc-i18n.js'));
        $patterns = [];

        foreach (preg_split('/\R/', $source) ?: [] as $line) {
            if (preg_match('/^\[("\^.*"),("(?:[^"\\\\]|\\\\.)*"),("(?:[^"\\\\]|\\\\.)*")\],?$/u', trim($line), $m)) {
                $patterns[] = [json_decode($m[1], true), json_decode($m[2], true), json_decode($m[3], true)];
            }
        }

        return $patterns;
    }

    public function test_every_dictionary_entry_has_english_and_portuguese(): void
    {
        $pairs = $this->dictionary();

        $this->assertGreaterThan(300, count($pairs));

        foreach ($pairs as $spanish => $translations) {
            $this->assertNotSame('', trim($translations['en'] ?? ''), "Falta inglés para «{$spanish}»");
            $this->assertNotSame('', trim($translations['pt'] ?? ''), "Falta portugués para «{$spanish}»");
        }

        foreach ($this->patterns() as [$regex, $en, $pt]) {
            $this->assertNotSame(false, @preg_match('/'.$regex.'/u', ''), "Patrón inválido: {$regex}");
            $this->assertNotSame('', $en);
            $this->assertNotSame('', $pt);
        }
    }

    public function test_portuguese_is_not_a_copy_of_spanish_in_long_phrases(): void
    {
        foreach ($this->dictionary() as $spanish => $translations) {
            if (mb_strlen($spanish) > 25) {
                $this->assertNotSame($spanish, $translations['pt'], "El portugués de «{$spanish}» sigue igual al español");
                $this->assertNotSame($spanish, $translations['en'], "El inglés de «{$spanish}» sigue igual al español");
            }
        }
    }

    public function test_views_have_no_spanish_text_without_translation(): void
    {
        $dictionary = $this->dictionary();
        $patterns = $this->patterns();
        $spanish = '/[A-Za-zÁ-ú]{3}/u';
        $missing = [];

        foreach ($this->bladeFiles() as $file) {
            foreach ($this->visibleTexts((string) file_get_contents($file)) as $text) {
                if (isset($dictionary[$text]) || in_array($text, self::NO_TRANSLATE, true) || ! preg_match($spanish, $text)) {
                    continue;
                }

                foreach ($patterns as [$regex]) {
                    if (preg_match('/'.$regex.'/u', $text)) {
                        continue 2;
                    }
                }

                $missing[] = str_replace(base_path().'/', '', $file).' → '.$text;
            }
        }

        $this->assertSame([], $missing, "Textos en español sin traducción EN/PT:\n".implode("\n", $missing));
    }

    public function test_layout_loads_dictionary_before_the_store_script_and_portada_does_not_duplicate_the_picker(): void
    {
        $layout = (string) file_get_contents(resource_path('views/layouts/market.blade.php'));

        $this->assertLessThan(strpos($layout, 'js/undc-tienda.js'), strpos($layout, 'js/undc-i18n.js'));

        $store = (string) file_get_contents(public_path('js/undc-tienda.js'));
        $this->assertStringContainsString("'pt-BR'", $store);
        $this->assertStringContainsString('UNDC_I18N', $store);

        $portada = (string) file_get_contents(public_path('js/undc-portada.js'));
        $this->assertStringNotContainsString('data-language-picker', $portada);
    }

    /** @return list<string> */
    private function bladeFiles(): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'), FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if (str_ends_with($file->getPathname(), '.blade.php')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }

    /** @return list<string> */
    private function visibleTexts(string $blade): array
    {
        $blade = preg_replace('/\{\{--.*?--\}\}/su', '', $blade);
        $blade = preg_replace('/<(script|style)\b.*?<\/\1>/isu', '', (string) $blade);
        $blade = preg_replace('/@(php|verbatim).*?@end\1/su', '', (string) $blade);
        // Los @foreach con arreglos en línea (tarjetas del chat) llevan SVG: se revisan aparte, a mano.
        $blade = preg_replace('/@foreach\s*\(\s*\[.*?\]\s+as\s+[^)]*\)/su', '', (string) $blade);
        // Un dato dinámico ({{ $x }}) se cuenta como «1» para que encaje con los patrones numéricos.
        $blade = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/su', '1', (string) $blade);
        $blade = preg_replace('/(?<!\w)@\w+(\([^)\n]*\))?/u', '', (string) $blade);

        preg_match_all('/>([^<>]+)</u', (string) $blade, $text);
        preg_match_all('/\b(?:placeholder|aria-label|title|alt)="([^"]+)"/u', (string) $blade, $attributes);

        $texts = [];

        foreach (array_merge($text[1], $attributes[1]) as $candidate) {
            $candidate = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($candidate)));

            if (mb_strlen($candidate) >= 2 && ! str_contains($candidate, '$') && ! str_contains($candidate, ')')) {
                $texts[$candidate] = $candidate;
            }
        }

        return array_values($texts);
    }
}
