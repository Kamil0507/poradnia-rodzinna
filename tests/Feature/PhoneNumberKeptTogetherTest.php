<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Blocks\PhoneNumber;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\HtmlString;
use Tests\TestCase;

/**
 * Numer telefonu w tekście z panelu nie łamie się w środku wiersza
 * („84 664 / 22 49” we wstępie formularza na telefonie). Spacje wewnątrz
 * numeru są twarde we wszystkich tekstach bloków, a godziny zostają.
 */
final class PhoneNumberKeptTogetherTest extends TestCase
{
    use RefreshDatabase;

    private const NUMBER = "84\u{00A0}664\u{00A0}22\u{00A0}49";

    public function test_numer_we_wstepie_bloku_ma_twarde_spacje_a_godzina_zostaje(): void
    {
        $this->publish([[
            'type' => 'contact-form',
            'data' => [
                'heading' => 'Napisz do nas',
                'lead' => 'Wizyt nie umawiamy tą drogą — zadzwoń pod 84 664 22 49 w godz. 7:00–9:30.',
            ],
        ]]);

        $response = $this->get('/test')->assertOk();

        $response->assertSee('zadzwoń pod '.self::NUMBER.' w godz. 7:00–9:30.', escape: false);
    }

    public function test_numer_w_tresci_z_edytora_ma_twarde_spacje(): void
    {
        $this->publish([[
            'type' => 'prose',
            'data' => [
                'heading' => 'Rejestracja',
                'text' => '<p>Rejestracja: <strong>84 664 22 49</strong>, od 8:00 do 18:00.</p>',
            ],
        ]]);

        $response = $this->get('/test')->assertOk();

        $response->assertSee('<strong>'.self::NUMBER.'</strong>, od 8:00 do 18:00.', escape: false);
    }

    public function test_tekst_z_panelu_dalej_jest_escapowany(): void
    {
        $this->publish([[
            'type' => 'contact-form',
            'data' => ['heading' => 'Napisz do nas', 'lead' => '<b>84 664 22 49</b>'],
        ]]);

        $response = $this->get('/test')->assertOk();

        $response->assertSee('&lt;b&gt;'.self::NUMBER.'&lt;/b&gt;', escape: false);
    }

    /** W HTML zmienia się tylko tekst — atrybuty i skrypty zostają co do bajtu. */
    public function test_w_html_zmienia_sie_tylko_tekst_miedzy_znacznikami(): void
    {
        $html = '<a title="84 664 22 49" href="/kontakt">84 664 22 49</a><script>var n = "84 664 22 49";</script>';

        $result = PhoneNumber::keepTogetherIn(new HtmlString($html));

        $this->assertSame(
            '<a title="84 664 22 49" href="/kontakt">'.self::NUMBER.'</a><script>var n = "84 664 22 49";</script>',
            $result->toHtml(),
        );
    }

    public function test_numer_w_wierszach_kolekcji_ma_twarde_spacje(): void
    {
        $result = PhoneNumber::keepTogetherIn(['items' => collect([['text' => 'także 660 945 008.']])]);

        $this->assertSame("także 660\u{00A0}945\u{00A0}008.", $result['items'][0]['text']);
    }

    /** @param list<array<string, mixed>> $content */
    private function publish(array $content): void
    {
        Page::query()->create([
            'title' => 'Test',
            'slug' => 'test',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }
}
