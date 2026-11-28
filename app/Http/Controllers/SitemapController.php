<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Pages\Page;
use Illuminate\Http\Response;

/**
 * sitemap.xml generowany z bazy, a nie plik na dysku.
 *
 * Trafiają tu wyłącznie strony opublikowane i oznaczone jako indeksowane —
 * mapa witryny nie może zapraszać robota tam, gdzie meta robots mówi noindex.
 */
final class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $pages = Page::query()
            ->published()
            ->where('robots_index', true)
            ->orderBy('slug')
            ->get();

        return response()
            ->view('cms::sitemap', ['pages' => $pages])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
