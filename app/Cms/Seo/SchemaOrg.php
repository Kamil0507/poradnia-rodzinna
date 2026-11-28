<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use App\Cms\Blocks\RenderedBlock;
use App\Cms\Pages\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Komponent <x-schema :page="$page" :blocks="$blocks" /> — JSON-LD w <head>.
 *
 * @property array<string, mixed> $graph
 */
final class SchemaOrg extends Component
{
    /** @var array<string, mixed> */
    public array $graph;

    /** @param Collection<int, RenderedBlock>|null $blocks */
    public function __construct(
        StructuredData $structuredData,
        Page $page,
        ?Collection $blocks = null,
    ) {
        $this->graph = $structuredData->forPage($page, $blocks ?? collect());
    }

    public function render(): View
    {
        return view('cms::components.schema');
    }
}
