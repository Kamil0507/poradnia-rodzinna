<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Blocks\BlockRenderer;
use App\Cms\Pages\Page;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Podgląd na żywo dla panelu (ramka obok edytora).
 *
 * Pokazuje NIEZAPISANY stan formularza: ekran edycji odkłada go do cache
 * pod losowym tokenem (EditPage::storeLivePreview). Gdy w cache nic nie ma
 * (pierwsze otwarcie, wygasło), pokazujemy zapisany szkic. Adres jest
 * podpisany jak zwykły podgląd, a token wiąże go z konkretną kartą edycji.
 */
final class LivePreviewController extends Controller
{
    public static function cacheKey(Page $page, string $token): string
    {
        return 'cms-live-preview:'.$page->getKey().':'.$token;
    }

    public function __invoke(BlockRenderer $renderer, Page $page, string $token): Response
    {
        $content = Cache::get(self::cacheKey($page, $token));

        return response()
            ->view('pages.show', [
                'page' => $page,
                'blocks' => $renderer->prepare(is_array($content) ? $content : $page->content, $page),
                'preview' => true,
            ])
            ->header('Cache-Control', 'no-store');
    }
}
