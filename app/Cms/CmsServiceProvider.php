<?php

declare(strict_types=1);

namespace App\Cms;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockRegistry;
use App\Cms\Consent\ConsentRepository;
use App\Cms\Console\ClearCacheCommand;
use App\Cms\Console\ListBlocksCommand;
use App\Cms\Console\MigrateMediaCommand;
use App\Cms\Console\StressPreviewCommand;
use App\Cms\Media\MediaResolver;
use App\Cms\Media\StoreImageDimensions;
use App\Cms\Menus\MenuNav;
use App\Cms\Menus\MenuService;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageHierarchy;
use App\Cms\Seo\SchemaOrg;
use App\Cms\Seo\SeoMeta;
use App\Cms\Settings\FundingItem;
use App\Cms\Settings\SettingsRepository;
use App\Cms\Support\CmsCache;
use App\Cms\Support\LinkResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

/**
 * Rdzeń CMS-a.
 *
 * Reguły trzymające ten katalog gotowym do wydzielenia jako creospace/cms:
 *  1. app/Cms NIE zależy od niczego z App\ (poza App\Cms),
 *  2. widoki core zawsze przez namespace 'cms::',
 *  3. wszystko konfigurowalne przez config('cms.*'), zero hardkodu.
 */
final class CmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BlockRegistry::class, function (Application $app): BlockRegistry {
            $blocks = array_map(
                static fn (string $class): Block => $app->make($class),
                array_values(config('cms.blocks', [])),
            );

            return new BlockRegistry($blocks);
        });

        // scoped() => cache slugów, zasobów i menu żyje tylko w obrębie requestu.
        $this->app->scoped(CmsCache::class);
        $this->app->scoped(LinkResolver::class);
        $this->app->scoped(MediaResolver::class);
        $this->app->scoped(MenuService::class);
    }

    public function boot(): void
    {
        // Po wydzieleniu do paczki: __DIR__.'/../resources/views'
        $this->loadViewsFrom(
            resource_path('views/cms'),
            (string) config('cms.views_namespace', 'cms'),
        );

        // <x-seo :page="$page" /> — komponent klasowy, żeby SeoBuilder
        // przyszedł przez kontener, a nie był wołany z widoku.
        Blade::component('seo', SeoMeta::class);
        Blade::component('nav', MenuNav::class);
        Blade::component('schema', SchemaOrg::class);

        // Layout dostaje ustawienia globalne jako $site, zamiast sięgać
        // po repozytorium z poziomu widoku. Obraz pasa pod stopką
        // rozwiązujemy tutaj z tego samego powodu: widok ma dostać
        // gotowe ImageData, a nie wołać resolvera mediów.
        View::composer('components.layouts.app', function ($view): void {
            $settings = app(SettingsRepository::class)->current();
            $page = $view->getData()['page'] ?? null;

            $view->with([
                // Strony nadrzędne do okruszków (PageHierarchy — to samo
                // źródło co BreadcrumbList w danych strukturalnych).
                'breadcrumbAncestors' => $page instanceof Page && ! $page->isHome()
                    ? app(PageHierarchy::class)->ancestors($page->slug)
                    : [],
                'site' => $settings,
                // Pas projektów unijnych nad stopką: każdy projekt z gotowym
                // obrazem zestawienia znaków (ALT z biblioteki mediów).
                'fundingItems' => array_map(static fn (FundingItem $item): array => [
                    'item' => $item,
                    'image' => $item->imageId === null
                        ? null
                        : app(MediaResolver::class)->resolve([
                            'media_id' => $item->imageId,
                            'decorative' => false,
                        ]),
                ], $settings->fundingItems),
                // Skrypty śledzące i baner zgód (Ustawienia → Skrypty i zgody).
                'consent' => app(ConsentRepository::class)->current(),
            ]);
        });

        // Limit zgłoszeń z jednego adresu IP. Strona firmowa dostaje
        // kilka wiadomości dziennie — pięć na godzinę to zapas, a bot
        // zatrzymuje się po pierwszej serii.
        RateLimiter::for('cms-contact', fn (Request $request): Limit => Limit::perMinutes(
            (int) config('cms.contact.throttle.minutes'),
            (int) config('cms.contact.throttle.attempts'),
        )->by((string) $request->ip()));

        // Wymiary obrazu zapisujemy raz, przy wgraniu pliku — dzięki temu
        // <img> ma width/height i strona nie skacze podczas ładowania.
        Event::listen(MediaHasBeenAddedEvent::class, StoreImageDimensions::class);

        if ($this->app->runningInConsole()) {
            $this->commands([
                ClearCacheCommand::class,
                ListBlocksCommand::class,
                MigrateMediaCommand::class,
                StressPreviewCommand::class,
            ]);
        }
    }
}
