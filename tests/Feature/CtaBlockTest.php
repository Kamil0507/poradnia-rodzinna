<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Wezwanie do działania (CTA): napis przycisku.
 */
final class CtaBlockTest extends TestCase
{
    use RefreshDatabase;

    /**
     * „Zadzwoń: 84 664 22 49” łamało się w środku numeru („22 / 49”).
     * Spacje wewnątrz numeru są twarde, a przed numerem napis może się
     * zawinąć normalnie.
     */
    public function test_numer_telefonu_w_przycisku_nie_lamie_sie_w_srodku(): void
    {
        $this->publish('Zadzwoń: 84 664 22 49', 'tel:+48846642249');

        $response = $this->get('/test');

        $response->assertOk();
        $response->assertSee("Zadzwoń: 84\u{00A0}664\u{00A0}22\u{00A0}49</span></a>", escape: false);
    }

    public function test_napis_bez_numeru_zostaje_bez_zmian(): void
    {
        $this->publish('Umów wizytę w poradni specjalistycznej', '/kontakt');

        $response = $this->get('/test');

        $response->assertOk();
        $response->assertSee('>Umów wizytę w poradni specjalistycznej</span></a>', escape: false);
    }

    private function publish(string $label, string $url): void
    {
        $content = [[
            'type' => 'cta',
            'data' => [
                'heading' => 'Umów wizytę',
                'tone' => 'navy',
                'link' => ['type' => 'url', 'url' => $url, 'label' => $label, 'new_tab' => false],
            ],
        ]];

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
