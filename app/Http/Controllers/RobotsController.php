<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * robots.txt serwowany przez aplikację, żeby adres sitemapy był zawsze
 * zgodny z bieżącą domeną (lokalnie, na staging i na produkcji).
 *
 * Na środowiskach nieprodukcyjnych blokujemy wszystko — staging
 * zaindeksowany przez Google to klasyczny sposób na zduplikowaną treść.
 */
final class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = app()->environment('production')
            ? [
                'User-agent: *',
                'Disallow: /admin',
                'Disallow: /_preview',
                '',
                'Sitemap: '.url('/sitemap.xml'),
            ]
            : [
                '# Środowisko nieprodukcyjne — nie indeksujemy niczego.',
                'User-agent: *',
                'Disallow: /',
            ];

        return response(implode("\n", $lines)."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
