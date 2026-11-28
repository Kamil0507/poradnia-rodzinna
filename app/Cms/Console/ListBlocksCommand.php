<?php

declare(strict_types=1);

namespace App\Cms\Console;

use App\Cms\Blocks\BlockRegistry;
use Illuminate\Console\Command;
use Illuminate\Contracts\View\Factory as ViewFactory;

/**
 * Weryfikacja zasady "jedno źródło prawdy".
 *
 * Jeżeli ta tabela się zgadza, panel i frontend nie mogą się rozjechać:
 * każdy zarejestrowany blok ma istniejący widok. Komenda zwraca błąd,
 * gdy jakiemuś blokowi brakuje widoku — nadaje się do CI.
 */
final class ListBlocksCommand extends Command
{
    protected $signature = 'cms:blocks';

    protected $description = 'Lista zarejestrowanych bloków treści wraz z ich widokami';

    public function handle(BlockRegistry $registry, ViewFactory $views): int
    {
        $namespace = (string) config('cms.views_namespace', 'cms');
        $rows = [];
        $missing = 0;

        foreach ($registry->all() as $block) {
            $projectView = $block->view();
            $coreView = $namespace.'::'.$projectView;

            if ($views->exists($projectView)) {
                $view = $projectView;
                $source = 'projekt';
            } elseif ($views->exists($coreView)) {
                $view = $coreView;
                $source = 'core';
            } else {
                $view = $projectView;
                $source = 'BRAK WIDOKU';
                $missing++;
            }

            $rows[] = [
                $block->type(),
                $block->label(),
                $block->group(),
                $view,
                $source,
                $block->maxItems() ?? '—',
                $block::class,
            ];
        }

        $this->table(
            ['type', 'label', 'grupa', 'widok', 'źródło', 'max', 'klasa'],
            $rows,
        );

        if ($missing > 0) {
            $this->error("Bloków bez widoku: {$missing}. Utwórz brakujące pliki Blade.");

            return self::FAILURE;
        }

        $this->info('Zarejestrowanych bloków: '.count($rows).'. Każdy ma widok.');

        return self::SUCCESS;
    }
}
