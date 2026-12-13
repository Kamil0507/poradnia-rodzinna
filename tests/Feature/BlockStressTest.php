<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockRegistry;
use App\Cms\Dev\BlockFixtures;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Odporność bloków: każdy zarejestrowany blok w skrajnych konfiguracjach.
 *
 * Dane powstają ze schematu bloku w panelu (BlockFixtures), więc nowy blok
 * dopisany do config/cms.php trafia tu sam. Dla każdego wariantu strona
 * musi się wyrenderować bez wyjątku i bez pustych lub zepsutych elementów.
 */
final class BlockStressTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function blockProvider(): array
    {
        $provider = [];

        foreach ((require dirname(__DIR__, 2).'/config/cms.php')['blocks'] as $class) {
            $provider[class_basename($class)] = [$class];
        }

        return $provider;
    }

    /** @param class-string<Block> $class */
    #[DataProvider('blockProvider')]
    public function test_blok_renderuje_sie_poprawnie_w_kazdym_wariancie(string $class): void
    {
        $block = app(BlockRegistry::class)->get(app($class)->type());
        $fixtures = new BlockFixtures;

        foreach (BlockFixtures::variants() as $variant) {
            $slug = 'stres-'.$variant;
            $this->publish($slug, [['type' => $block->type(), 'data' => $fixtures->data($block, $variant)]]);

            $this->assertPageIsSound('/'.$slug, $block->type().' / '.$variant);
        }
    }

    /**
     * Wszystkie bloki naraz: identyfikatory i powiązania aria nie mogą się
     * gryźć między blokami.
     */
    public function test_wszystkie_bloki_na_jednej_stronie_nie_dubluja_identyfikatorow(): void
    {
        $fixtures = new BlockFixtures;
        $content = array_map(
            fn (Block $block): array => ['type' => $block->type(), 'data' => $fixtures->data($block, 'maximum')],
            array_values(app(BlockRegistry::class)->all()),
        );

        $this->publish('stres-wszystko', $content);

        $this->assertPageIsSound('/stres-wszystko', 'wszystkie bloki');
    }

    /** @param array<int, array<string, mixed>> $content */
    private function publish(string $slug, array $content): void
    {
        Page::query()->create([
            'title' => 'Stres '.$slug,
            'slug' => $slug,
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }

    private function assertPageIsSound(string $url, string $case): void
    {
        $html = $this->get($url)->assertOk()->getContent();

        $start = strpos($html, '<main');
        $main = substr($html, $start, strpos($html, '</main>') - $start);

        $this->assertStringNotContainsString('<script>alert', $main, "[{$case}] HTML z treści nie został zescapowany.");

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new DOMXPath($document);

        $this->assertSame(0, $xpath->query('//main//a[@href="" or @href="#" or @href="mailto:" or @href="tel:"]')->length, "[{$case}] Odnośnik bez celu.");
        $this->assertSame(0, $xpath->query('//main//a[not(normalize-space()) and not(@aria-label) and not(@aria-labelledby)]')->length, "[{$case}] Odnośnik bez nazwy.");
        $this->assertSame(0, $xpath->query('//main//ul[not(li)] | //main//ol[not(li)]')->length, "[{$case}] Pusta lista.");
        $this->assertSame(0, $xpath->query('//main//*[self::h1 or self::h2 or self::h3 or self::h4 or self::h5 or self::h6][not(normalize-space())]')->length, "[{$case}] Pusty nagłówek.");

        $ids = [];

        foreach ($xpath->query('//*[@id]') as $element) {
            /** @var DOMElement $element */
            $ids[] = $element->getAttribute('id');
        }

        $duplicates = array_keys(array_filter(array_count_values($ids), static fn (int $count): bool => $count > 1));
        $this->assertSame([], $duplicates, "[{$case}] Powtórzone identyfikatory.");

        foreach ($xpath->query('//*[@aria-labelledby or @aria-describedby]') as $element) {
            /** @var DOMElement $element */
            $refs = trim($element->getAttribute('aria-labelledby').' '.$element->getAttribute('aria-describedby'));

            foreach (preg_split('/\s+/', $refs) ?: [] as $id) {
                $this->assertContains($id, $ids, "[{$case}] aria wskazuje na nieistniejący „{$id}”.");
            }
        }
    }
}
