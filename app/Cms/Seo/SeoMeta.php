<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Pages\Page;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Komponent <x-seo :page="$page" /> — cała sekcja meta w jednym miejscu.
 *
 * Klasa, a nie komponent anonimowy, żeby SeoBuilder przyszedł przez
 * kontener zamiast być wołany z poziomu widoku.
 */
final class SeoMeta extends Component
{
    public SeoData $seo;

    public function __construct(SeoBuilder $builder, Page $page, bool $preview = false)
    {
        $this->seo = $builder->forPage($page, noindex: $preview);
    }

    public function render(): View
    {
        return view('cms::components.seo');
    }
}
