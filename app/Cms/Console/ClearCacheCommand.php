<?php

declare(strict_types=1);

namespace App\Cms\Console;

use App\Cms\Support\CmsCache;
use Illuminate\Console\Command;

/**
 * Ręczne unieważnienie cache'u treści.
 *
 * Potrzebne po zmianach, których model nie zauważy: edycji danych wprost
 * w bazie, imporcie albo wdrożeniu nowej wersji szablonów.
 */
final class ClearCacheCommand extends Command
{
    protected $signature = 'cms:cache:clear';

    protected $description = 'Unieważnia cache stron i menu';

    public function handle(CmsCache $cache): int
    {
        $cache->flush();

        $this->info('Cache CMS-a unieważniony (wersja: '.$cache->version().').');

        return self::SUCCESS;
    }
}
