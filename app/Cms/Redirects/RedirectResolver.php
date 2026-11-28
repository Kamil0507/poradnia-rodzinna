<?php

declare(strict_types=1);

namespace App\Cms\Redirects;

use App\Cms\Support\LinkResolver;
use Illuminate\Http\Request;

/**
 * Znajduje przekierowanie dla ścieżki, która nic nie zwróciła.
 *
 * Dwie rzeczy, które robi poza zwykłym „znajdź wiersz":
 *
 *  1. SKRACA ŁAŃCUCHY. Jeśli /a prowadzi do /b, a /b do /c, przeglądarka
 *     dostaje od razu /c. Łańcuch przekierowań kosztuje czas ładowania
 *     i rozmywa sygnały SEO, a powstaje sam z siebie po kilku zmianach slugów.
 *  2. WYKRYWA PĘTLE. Reguła wskazująca na samą siebie (albo cykl przez
 *     kilka reguł) nie przekierowuje w ogóle — zostaje uczciwe 404
 *     zamiast ERR_TOO_MANY_REDIRECTS.
 */
final class RedirectResolver
{
    private const MAX_HOPS = 5;

    public function __construct(
        private readonly LinkResolver $links,
        private readonly Request $request,
    ) {}

    public function resolve(string $path): ?ResolvedRedirect
    {
        $from = Redirect::normalize($path);

        $first = $this->find($from);

        if ($first === null) {
            return null;
        }

        $redirect = $first;
        $seen = [$from];
        $url = null;

        for ($hop = 0; $hop < self::MAX_HOPS; $hop++) {
            $url = $this->targetUrl($redirect);

            if ($url === null) {
                return null;
            }

            $nextPath = $this->internalPath($url);

            // Cel zewnętrzny: dalej nie idziemy.
            if ($nextPath === null) {
                break;
            }

            if (in_array($nextPath, $seen, true)) {
                return null;
            }

            $next = $this->find($nextPath);

            // Cel nigdzie dalej nie prowadzi — to jest adres docelowy.
            if ($next === null) {
                break;
            }

            $seen[] = $nextPath;
            $redirect = $next;
        }

        // Kod bierzemy z pierwszej reguły: to ją administrator skonfigurował
        // dla tego adresu, pośrednie kroki są szczegółem implementacyjnym.
        return new ResolvedRedirect($url, $first->status_code, $first);
    }

    private function find(string $path): ?Redirect
    {
        return Redirect::query()
            ->active()
            ->where('from_path', $path)
            ->first();
    }

    private function targetUrl(Redirect $redirect): ?string
    {
        return $this->links->href([
            'type' => $redirect->target_type->value,
            'page_id' => $redirect->target_page_id,
            'url' => $redirect->target_url,
        ]);
    }

    /** Ścieżka wewnątrz serwisu albo null dla adresu zewnętrznego. */
    private function internalPath(string $url): ?string
    {
        $parts = parse_url($url);

        if (isset($parts['host']) && $parts['host'] !== $this->request->getHost()) {
            return null;
        }

        // mailto: i tel: nie mają ścieżki, którą dałoby się śledzić dalej.
        if (isset($parts['scheme']) && ! in_array($parts['scheme'], ['http', 'https'], true)) {
            return null;
        }

        return Redirect::normalize($parts['path'] ?? '');
    }
}
