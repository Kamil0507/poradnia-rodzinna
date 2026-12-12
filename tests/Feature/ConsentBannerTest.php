<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Cms\Settings\SettingsRepository;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ConsentBannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_wylaczony_w_panelu_baner_sie_nie_renderuje(): void
    {
        app(SettingsRepository::class)->save(['consent_enabled' => false]);

        $html = $this->pageHtml();

        $this->assertStringNotContainsString('data-consent-banner', $html);
        $this->assertStringNotContainsString('id="consent-config"', $html);
    }

    /**
     * Bez skryptu baner się nie pokazuje: żaden opcjonalny skrypt i tak
     * się nie uruchomi, więc nie ma czego odmawiać.
     */
    public function test_baner_jest_nazwanym_regionem_ukrytym_do_czasu_skryptu(): void
    {
        $this->enableConsent();

        $xpath = $this->xpath($this->pageHtml());
        $banner = $this->single($xpath, '//section[@data-consent-banner]');

        $this->assertTrue($banner->hasAttribute('hidden'));
        $this->assertSame('Pliki cookies na naszej stronie', $this->single($xpath, '//*[@id="'.$banner->getAttribute('aria-labelledby').'"]')->textContent);
        $this->assertFalse($banner->hasAttribute('role'), 'Baner to region, nie modal.');
        $this->assertFalse($banner->hasAttribute('aria-modal'));
    }

    /** Odmowa ma być tak samo łatwa jak zgoda — bez dark patterns. */
    public function test_akceptacja_i_odmowa_wygladaja_tak_samo(): void
    {
        $this->enableConsent();

        $xpath = $this->xpath($this->pageHtml());

        $this->assertSame(
            $this->single($xpath, '//button[@data-consent-accept]')->getAttribute('class'),
            $this->single($xpath, '//button[@data-consent-reject]')->getAttribute('class'),
        );
    }

    public function test_kategorie_maja_etykiety_i_opisy_a_niezbedne_sa_zablokowane(): void
    {
        $this->enableConsent();

        $xpath = $this->xpath($this->pageHtml());
        $boxes = [];

        foreach ($xpath->query('//form[@data-consent-settings]//input[@type="checkbox"]') as $checkbox) {
            /** @var DOMElement $checkbox */
            $label = $this->single($xpath, '//label[@for="'.$checkbox->getAttribute('id').'"]');
            $description = $this->single($xpath, '//*[@id="'.$checkbox->getAttribute('aria-describedby').'"]');

            $boxes[$checkbox->getAttribute('name')] = [
                'label' => trim((string) preg_replace('/\s+/', ' ', $label->textContent)),
                'description' => $description->textContent,
                'locked' => $checkbox->hasAttribute('checked') && $checkbox->hasAttribute('disabled'),
            ];
        }

        $this->assertSame(['necessary', 'analytics', 'marketing', 'media'], array_keys($boxes));
        $this->assertSame(['label' => 'Niezbędne (zawsze aktywne)', 'description' => 'Działanie strony.', 'locked' => true], $boxes['necessary']);
        $this->assertSame(['label' => 'Analityczne', 'description' => 'Liczenie odwiedzin.', 'locked' => false], $boxes['analytics']);
        $this->assertFalse($boxes['media']['locked']);
    }

    public function test_przelacznik_ustawien_wskazuje_zwiniety_panel(): void
    {
        $this->enableConsent();

        $xpath = $this->xpath($this->pageHtml());
        $toggle = $this->single($xpath, '//button[@data-consent-open-settings]');

        $this->assertSame('false', $toggle->getAttribute('aria-expanded'));
        $this->assertTrue($this->single($xpath, '//*[@id="'.$toggle->getAttribute('aria-controls').'"]')->hasAttribute('hidden'));
    }

    public function test_skrypt_dostaje_wersje_i_klucze_kategorii_bez_tresci(): void
    {
        $this->enableConsent();

        $config = json_decode($this->single($this->xpath($this->pageHtml()), '//script[@id="consent-config"]')->textContent, true);

        $this->assertSame('2026-12-12', $config['version']);
        $this->assertSame(['key' => 'necessary', 'required' => true, 'cookies' => []], $config['categories'][0]);
        $this->assertSame(['key' => 'analytics', 'required' => false, 'cookies' => ['_ga', '_ga_*']], $config['categories'][1]);
    }

    public function test_stopka_ma_przycisk_ustawien_cookies(): void
    {
        $this->enableConsent();

        $button = $this->single($this->xpath($this->pageHtml()), '//footer//button[@data-consent-manage]');

        $this->assertSame('Ustawienia cookies', trim($button->textContent));
        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertTrue($button->hasAttribute('hidden'), 'Bez skryptu przycisk nie miałby czego otworzyć.');
    }

    private function enableConsent(): void
    {
        app(SettingsRepository::class)->save([
            'consent_enabled' => true,
            'consent_version' => '2026-12-12',
            'consent_title' => 'Pliki cookies na naszej stronie',
            'consent_text' => 'Używamy plików cookies do statystyki odwiedzin.',
            'consent_descriptions' => [
                'necessary' => 'Działanie strony.',
                'analytics' => 'Liczenie odwiedzin.',
            ],
        ]);
    }

    private function pageHtml(): string
    {
        Page::query()->create([
            'title' => 'O nas',
            'slug' => 'o-nas',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [['type' => 'hero', 'data' => ['heading' => 'O nas', 'variant' => 'default']]],
        ]);

        return $this->get('/o-nas')->assertOk()->getContent();
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function single(DOMXPath $xpath, string $query): DOMElement
    {
        $nodes = $xpath->query($query);

        $this->assertSame(1, $nodes->length, "Oczekiwano dokładnie jednego elementu: {$query}");

        return $nodes->item(0);
    }
}
