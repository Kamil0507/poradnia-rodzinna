<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Blocks\BlockRenderer;
use App\Cms\Pages\Page;
use Illuminate\Contracts\View\View;

/**
 * Podgląd wersji roboczej.
 *
 * Renderuje content (szkic), a nie published_content, i działa także dla
 * stron o statusie „Szkic". Dostęp chroni podpis w adresie (middleware
 * 'signed'), więc link da się pokazać komuś bez konta w panelu, a po
 * upływie ważności przestaje działać.
 *
 * Widok dostaje flagę preview, która dokłada pasek ostrzegawczy
 * i meta robots=noindex — żeby nikt nie pomylił szkicu z żywą stroną
 * ani nie wpuścił go do wyszukiwarki.
 */
final class PagePreviewController extends Controller
{
    public function __invoke(BlockRenderer $renderer, Page $page): View
    {
        return view('pages.show', [
            'page' => $page,
            'blocks' => $renderer->prepare($page->content, $page),
            'preview' => true,
        ]);
    }
}
