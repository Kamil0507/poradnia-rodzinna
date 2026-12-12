<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Baner powitalny realizacji (widok blocks.hero).
 */
final class ClinicHeroBlockTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Zdjęcie hero to LCP strony: leniwe ładowanie opóźniałoby pierwszy
     * ekran, a pozostałe obrazy nadal mają czekać na przewinięcie.
     */
    public function test_zdjecie_hero_laduje_sie_od_razu_i_z_wysokim_priorytetem(): void
    {
        $media = $this->mediaItem(alt: 'Budynek przychodni');

        Page::query()->create([
            'title' => 'Start',
            'slug' => 'start',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => [[
                'type' => 'hero',
                'data' => [
                    'heading' => 'Poradnia Rodzinna',
                    'variant' => 'default',
                    'image' => ['media_id' => $media->id],
                ],
            ]],
        ]);

        $response = $this->get('/start');

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/<img(?=[^>]*class="[^"]*hero__image)(?=[^>]*loading="eager")(?=[^>]*fetchpriority="high")[^>]*>/',
            $response->getContent(),
        );
    }
}
