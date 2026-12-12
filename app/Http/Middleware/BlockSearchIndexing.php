<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Cms\Seo\SearchIndexing;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nagłówek X-Robots-Tag, dopóki indeksowanie jest wyłączone.
 *
 * Meta robots działa tylko w HTML-u. Nagłówek obejmuje każdą odpowiedź
 * (także sitemapę, strony błędów, przekierowania i panel), więc adres
 * testowy nie trafi do wyników nawet przez odnośnik wklejony gdzieś
 * w sieci. Rejestracja: początek grupy web (bootstrap/app.php) oraz
 * middleware panelu (AdminPanelProvider).
 */
final class BlockSearchIndexing
{
    public function __construct(private readonly SearchIndexing $indexing) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->indexing->allowed()) {
            $response->headers->set('X-Robots-Tag', SearchIndexing::NOINDEX);
        }

        return $response;
    }
}
