<?php

declare(strict_types=1);

namespace App\Cms\Seo;

/**
 * Roboty asystentów AI, którym ustawienie „Pozwól robotom AI” może
 * zamknąć serwis w robots.txt.
 *
 * Google-Extended nie jest osobnym robotem — to token, którym Google
 * pyta o zgodę na użycie treści w Gemini. Zakaz dla niego nie wpływa
 * na wyniki zwykłego wyszukiwania.
 */
final class AiCrawlers
{
    public const USER_AGENTS = ['GPTBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended'];
}
