<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kotwica bloku: pole w panelu i identyfikator sekcji na froncie.
 */
final class BlockAnchorTest extends TestCase
{
    use RefreshDatabase;

    public function test_sekcja_z_kotwica_dostaje_id_i_przyjmuje_fokus(): void
    {
        $this->publish([
            $this->block('page-header', ['heading' => 'Dla pacjenta']),
            $this->block('prose', ['heading' => 'Teksty łatwe do czytania', 'anchor' => 'teksty-etr']),
        ]);

        $section = $this->section('//section[@id="teksty-etr"]');

        $this->assertSame('-1', $section->getAttribute('tabindex'));
        $this->assertSame('sekcja-2-naglowek', $section->getAttribute('aria-labelledby'));
    }

    public function test_stala_kotwica_bloku_wygrywa_z_wpisana(): void
    {
        $this->publish([
            $this->block('page-header', ['heading' => 'Opieka']),
            $this->block('steps', ['heading' => 'Trzy kroki', 'items' => [['title' => 'Zadzwoń']], 'anchor' => 'jak-zaczac']),
        ]);

        $xpath = $this->xpath();

        $this->assertSame(1, $xpath->query('//section[@id="kroki"]')->length);
        $this->assertSame(0, $xpath->query('//*[@id="jak-zaczac"]')->length);
    }

    /**
     * JSON strony da się zmienić z pominięciem panelu, więc renderer
     * sam odrzuca wartości, których panel by nie przepuścił.
     */
    public function test_front_pomija_kotwice_niedozwolona_i_powtorzona(): void
    {
        $this->publish([
            $this->block('page-header', ['heading' => 'Strona']),
            $this->block('prose', ['heading' => 'Pierwsza', 'anchor' => 'wspolna']),
            $this->block('prose', ['heading' => 'Druga', 'anchor' => 'wspolna']),
            $this->block('prose', ['heading' => 'Trzecia', 'anchor' => '"><script>']),
            $this->block('prose', ['heading' => 'Czwarta', 'anchor' => 'main']),
        ]);

        $xpath = $this->xpath();

        // Strona to dokument (nagłówek i same teksty), więc nagłówek ma
        // identyfikator ze sluga — kotwicę dostał tylko pierwszy blok.
        $this->assertSame('pierwsza', $this->section('//section[@id="wspolna"]', $xpath)->getAttribute('aria-labelledby'));
        $this->assertSame(1, $xpath->query('//*[@id="main"]')->length);
        $this->assertSame(1, $xpath->query('//section[@tabindex="-1"]')->length);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function zleKotwiceProvider(): array
    {
        $format = 'Kotwica może zawierać tylko małe litery bez polskich znaków, '
            .'cyfry i pojedyncze myślniki, na przykład „teksty-etr”.';

        return [
            'wielkie litery' => ['Teksty-ETR', $format],
            'polskie znaki' => ['łatwe-teksty', $format],
            'spacja' => ['teksty etr', $format],
            'podwójny myślnik' => ['teksty--etr', $format],
            'identyfikator układu' => ['main', 'Kotwica „main” jest zarezerwowana dla serwisu. Wybierz inną nazwę.'],
            'stała kotwica innego bloku' => ['kroki', 'Kotwica „kroki” jest zarezerwowana dla serwisu. Wybierz inną nazwę.'],
            'identyfikator generowany' => ['sekcja-1-naglowek', 'Kotwica „sekcja-1-naglowek” jest zarezerwowana dla serwisu. Wybierz inną nazwę.'],
        ];
    }

    #[DataProvider('zleKotwiceProvider')]
    public function test_panel_odrzuca_zla_kotwice(string $kotwica, string $komunikat): void
    {
        $page = $this->draft([
            $this->block('prose', ['heading' => 'Teksty', 'width' => 'narrow', 'anchor' => $kotwica]),
        ]);

        $errors = $this->savedInPanel($page)->assertHasErrors()->errors()->all();

        $this->assertContains($komunikat, $errors);
    }

    public function test_panel_odrzuca_za_dluga_kotwice(): void
    {
        $page = $this->draft([
            $this->block('prose', ['heading' => 'Teksty', 'width' => 'narrow', 'anchor' => str_repeat('a', 61)]),
        ]);

        $this->savedInPanel($page)->assertHasErrors();
    }

    public function test_panel_odrzuca_te_sama_kotwice_w_dwoch_klockach(): void
    {
        $page = $this->draft([
            $this->block('prose', ['heading' => 'Pierwsza', 'width' => 'narrow', 'anchor' => 'teksty-etr']),
            $this->block('prose', ['heading' => 'Druga', 'width' => 'narrow', 'anchor' => 'teksty-etr']),
        ]);

        $errors = $this->savedInPanel($page)->assertHasErrors()->errors()->all();

        $this->assertContains(
            'Kotwica „teksty-etr” jest już użyta w innym klocku na tej stronie. Każda sekcja musi mieć inną.',
            $errors,
        );
    }

    public function test_panel_zapisuje_poprawna_kotwice(): void
    {
        $page = $this->draft([
            $this->block('prose', ['heading' => 'Teksty', 'width' => 'narrow', 'anchor' => 'teksty-etr']),
        ]);

        $this->savedInPanel($page)->assertHasNoErrors();

        $this->assertSame('teksty-etr', $page->fresh()->content[0]['data']['anchor']);
    }

    /** @param array<int, array<string, mixed>> $content */
    private function draft(array $content): Page
    {
        $this->actingAs(User::factory()->create());
        Filament::setCurrentPanel('admin');

        return Page::query()->create([
            'title' => 'Dla pacjenta',
            'slug' => 'dla-pacjenta',
            'status' => PageStatus::Draft,
            'content' => $content,
        ]);
    }

    private function savedInPanel(Page $page): Testable
    {
        return Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->call('save');
    }

    /** @param array<int, array<string, mixed>> $content */
    private function publish(array $content): Page
    {
        return Page::query()->create([
            'title' => 'Test',
            'slug' => 'test',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    private function section(string $query, ?DOMXPath $xpath = null): DOMElement
    {
        $nodes = ($xpath ?? $this->xpath())->query($query);

        $this->assertSame(1, $nodes->length, "Oczekiwana dokładnie jedna sekcja: {$query}");

        /** @var DOMElement */
        return $nodes->item(0);
    }

    private function xpath(): DOMXPath
    {
        $html = $this->get('/test')->assertOk()->getContent();

        $document = new DOMDocument;
        $poprzednie = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($poprzednie);

        return new DOMXPath($document);
    }
}
