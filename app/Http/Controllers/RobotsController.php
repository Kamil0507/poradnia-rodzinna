<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Seo\SearchIndexing;
use Illuminate\Http\Response;

/**
 * robots.txt serwowany przez aplikację, żeby adres sitemapy był zawsze
 * zgodny z bieżącą domeną (lokalnie, na staging i na produkcji).
 *
 * Trzy stany:
 *  - indeksowanie włączone (SearchIndexing) — normalne reguły i sitemapa,
 *  - produkcja z wyłączonym indeksowaniem — robot MOŻE pobierać strony,
 *    bo tylko wtedy zobaczy noindex (meta i X-Robots-Tag) i usunie adres
 *    z wyników. Disallow: / zostawiłby w Google adresy już zaindeksowane,
 *  - poza produkcją — blokujemy wszystko, nikt nie powinien tam trafić.
 */
final class RobotsController extends Controller
{
    public function __invoke(SearchIndexing $indexing): Response
    {
        $lines = match (true) {
            $indexing->allowed() => [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /_preview',
                '',
                'Sitemap: '.url('/sitemap.xml'),
            ],
            app()->environment('production') => [
                '# Indeksowanie wyłączone. Strony mają noindex, dlatego robot musi móc je pobrać.',
                'User-agent: *',
                'Disallow:',
            ],
            default => [
                '# Środowisko nieprodukcyjne — nie indeksujemy niczego.',
                'User-agent: *',
                'Disallow: /',
            ],
        };

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
