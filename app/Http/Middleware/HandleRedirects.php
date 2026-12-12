<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Cms\Redirects\RedirectResolver;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Przekierowania sprawdzamy DOPIERO przy 404.
 *
 * Dzięki temu:
 *  - istniejąca strona zawsze wygrywa z regułą przekierowania (reguła dla
 *    adresu, który znów działa, nie zabiera go użytkownikom),
 *  - normalny ruch nie płaci za dodatkowe zapytanie do bazy,
 *  - łapiemy zarówno trasy niedopasowane, jak i 404 z kontrolera.
 *
 * Trasy niedopasowane trafiają tu dzięki Route::fallback w routes/web.php.
 * Middleware grupy web uruchamia się tylko dla dopasowanej trasy, więc
 * bez niej np. /category/bez-kategorii kończyło się 404 przed tym kodem.
 */
final class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() !== 404) {
            return $response;
        }

        // Przekierowujemy tylko nawigację, nie wysyłki formularzy.
        if (! $request->isMethodSafe()) {
            return $response;
        }

        $redirect = app(RedirectResolver::class)->resolve($request->path());

        if ($redirect === null) {
            return $response;
        }

        $redirect->rule->registerHit();

        return new RedirectResponse($redirect->url, $redirect->statusCode);
    }
}
