<?php

namespace Tests\Unit;

use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * The Spanish texts have to keep up with the English ones.
 */
class SpanishTextsTest extends TestCase
{
    /**
     * Files where every text is in use, so all of them need a translation.
     */
    public function testEveryTextOfTheGameIsTranslated(): void
    {
        foreach (['t_admin', 't_commander', 't_interface', 't_messages', 't_resources', 't_story'] as $file) {
            $this->assertSame([], array_keys(array_diff_key($this->texts('en', $file), $this->texts('es', $file))), "Missing in es/{$file}.php");
        }

        $missions = array_filter($this->texts('en', 't_ingame'), fn (string $key): bool => preg_match('/^fleet\.mission_(?!label)/', $key) === 1, ARRAY_FILTER_USE_KEY);
        $this->assertSame([], array_keys(array_diff_key($missions, $this->texts('es', 't_ingame'))), 'Missing names of missions');
    }

    /**
     * A translation that loses a placeholder would hide an amount or a name.
     */
    public function testPlaceholdersAreKept(): void
    {
        foreach (glob(resource_path('lang/es/t_*.php')) ?: [] as $path) {
            $file = basename($path, '.php');
            $english = $this->texts('en', $file);

            foreach ($this->texts('es', $file) as $key => $text) {
                $this->assertArrayHasKey($key, $english, "{$file}.{$key} is not a text of the game");
                $this->assertSame($this->placeholders($english[$key]), $this->placeholders($text), "{$file}.{$key}");
            }
        }

        foreach (json_decode((string)file_get_contents(resource_path('lang/es.json')), true) as $english => $text) {
            $this->assertSame($this->placeholders($english), $this->placeholders($text), $english);
        }
    }

    /**
     * @return array<string, string>
     */
    private function texts(string $language, string $file): array
    {
        return array_filter(Arr::dot(require resource_path("lang/{$language}/{$file}.php")), fn (mixed $text): bool => is_string($text) && trim($text) !== '');
    }

    /**
     * @return array<int, string>
     */
    private function placeholders(string $text): array
    {
        preg_match_all('/(?<![\w:]):[a-z_]+/', $text, $found);
        $names = array_unique($found[0]);
        sort($names);

        return $names;
    }
}
