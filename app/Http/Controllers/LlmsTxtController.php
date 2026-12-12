<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Seo\LlmsTxt;
use Illuminate\Http\Response;

/**
 * /llms.txt — opis serwisu dla asystentów AI, składany z ustawień i stron.
 *
 * Przy wyłączonym indeksowaniu odpowiedź dostaje X-Robots-Tag: noindex
 * z globalnego middleware, tak jak każda inna.
 */
final class LlmsTxtController extends Controller
{
    public function __invoke(LlmsTxt $llmsTxt): Response
    {
        return response($llmsTxt->render())
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
