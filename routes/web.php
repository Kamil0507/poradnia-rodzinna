<?php

declare(strict_types=1);

use App\Http\Controllers\ContactFormController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PagePreviewController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', PageController::class)->name('cms.home');

Route::get('/sitemap.xml', SitemapController::class)->name('cms.sitemap');
Route::get('/robots.txt', RobotsController::class)->name('cms.robots');

Route::post('/formularz-kontaktowy/{page}', ContactFormController::class)
    ->middleware('throttle:cms-contact')
    ->name('cms.contact.store');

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
