<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Blocks\BlockRenderer;
use App\Cms\Pages\PageRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        Request $request,
        PageRepository $pages,
        BlockRenderer $renderer,
        ?string $slug = null,
    ): View|RedirectResponse {
        $homeSlug = (string) config('cms.home_slug');

        // Strona główna pod własnym slugiem (/home) byłaby drugą kopią „/".
        // Jeden adres = jeden wpis w wyszukiwarce i jedna pozycja w historii
        // czytnika ekranu, więc kierujemy na „/" na stałe, z zachowaniem
        // parametrów zapytania.
        if ($slug !== null && $slug === $homeSlug) {
            $query = $request->getQueryString();

            return redirect()->to(url('/').($query !== null ? '?'.$query : ''), 301);
        }

        $page = $pages->findPublished($slug ?? $homeSlug);

        if ($page === null) {
            throw new NotFoundHttpException;
        }

        return view('pages.show', [
            'page' => $page,
            'blocks' => $renderer->prepare($page->published_content, $page),
        ]);
    }
}
