<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Blocks\BlockRenderer;
use App\Cms\Pages\PageRepository;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Publiczna strona.
 *
 * Renderuje WYŁĄCZNIE published_content. Zapis w panelu zmienia szkic
 * (content) i nie rusza tego, co widzi odwiedzający — do czasu kliknięcia
 * „Opublikuj zmiany".
 */
final class PageController extends Controller
{
    public function __invoke(
        PageRepository $pages,
        BlockRenderer $renderer,
        ?string $slug = null,
    ): View {
        $page = $pages->findPublished($slug ?? (string) config('cms.home_slug'));

        if ($page === null) {
            throw new NotFoundHttpException;
        }

        return view('pages.show', [
            'page' => $page,
            'blocks' => $renderer->prepare($page->published_content, $page),
        ]);
    }
}
