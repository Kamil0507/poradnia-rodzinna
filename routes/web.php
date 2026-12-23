<?php

declare(strict_types=1);

use App\Http\Controllers\ContactFormController;
use App\Http\Controllers\LivePreviewController;
use App\Http\Controllers\LlmsTxtController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', PageController::class)->name('cms.home');

Route::get('/sitemap.xml', SitemapController::class)->name('cms.sitemap');
Route::get('/robots.txt', RobotsController::class)->name('cms.robots');
Route::get('/llms.txt', LlmsTxtController::class)->name('cms.llms');

Route::post('/formularz-kontaktowy/{page}', ContactFormController::class)
    ->middleware('throttle:cms-contact')
    ->name('cms.contact.store');

// Podgląd na żywo w panelu: niezapisany stan formularza z cache (token
// z ekranu edycji). Też podpisany, przed catch-all.
Route::get('/_preview/{page}/live/{token}', LivePreviewController::class)
    ->middleware('signed')
    ->where('token', '[A-Za-z0-9]{40}')
    ->name('cms.preview.live');

// Podgląd szkicu. Musi być PRZED catch-all i wymaga poprawnego podpisu.
Route::get('/_preview/{page}', PagePreviewController::class)
    ->middleware('signed')
    ->name('cms.preview');

/*
 * Catch-all dla stron CMS-a.
 *
 * MUSI być zarejestrowany jako ostatni, żeby nie przesłonił panelu /admin
 * ani żadnej trasy aplikacji.
 */
Route::get('/{slug}', PageController::class)
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('cms.page');

/*
 * Każdy inny adres (np. wielosegmentowe /category/bez-kategorii ze starego
 * WordPressa) to 404 — ale zwrócone Z WNĘTRZA grupy web. Bez tej trasy
 * router rzuca 404, zanim uruchomi jakikolwiek middleware grupy, więc
 * HandleRedirects nie miałby szansy sprawdzić tabeli przekierowań,
 * a strona błędu nie dostałaby sesji ani współdzielonych zmiennych widoku.
 */
Route::fallback(static function (): never {
    abort(404);
});
