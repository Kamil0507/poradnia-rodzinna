<?php

declare(strict_types=1);

namespace App\Cms\Seo;

/**
 * Czy wyszukiwarki mogą indeksować serwis.
 *
 * Indeksowanie trzeba włączyć świadomie (CMS_SEARCH_INDEXING=true) i działa
 * ono wyłącznie na produkcji, pod hostem z APP_URL. Adres testowy pokazywany
 * klientowi stoi na tym samym środowisku co docelowa strona, więc samo
 * „production” nie wystarcza: zaindeksowana kopia robocza zostałaby
 * w Google na długo po przełączeniu domeny. Warunek hosta sprawia, że flaga
 * włączona za wcześnie nie odblokuje ani adresu testowego, ani wariantu www.
 *
 * Gdy zwraca false, każda strona dostaje meta „noindex, nofollow”,
 * a odpowiedzi nagłówek X-Robots-Tag — bez względu na ustawienia SEO
 * pojedynczych stron.
 */
final class SearchIndexing
{
    public const NOINDEX = 'noindex, nofollow';

    public function allowed(): bool
    {
        if (! app()->environment('production') || ! config('cms.search_indexing')) {
            return false;
        }

        $canonicalHost = parse_url((string) config('app.url'), PHP_URL_HOST);

        return is_string($canonicalHost)
            && strcasecmp(request()->getHost(), $canonicalHost) === 0;
    }
}
