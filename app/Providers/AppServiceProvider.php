<?php

declare(strict_types=1);

namespace App\Providers;

use App\Cms\Forms\Submission;
use App\Cms\Media\MediaItem;
use App\Cms\Menus\Menu;
use App\Cms\Pages\Page;
use App\Cms\Redirects\Redirect;
use App\Policies\MediaItemPolicy;
use App\Policies\MenuPolicy;
use App\Policies\PagePolicy;
use App\Policies\RedirectPolicy;
use App\Policies\SubmissionPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPolicies();
    }

    /**
     * Policies rejestrujemy tutaj, a nie atrybutem #[UsePolicy] na modelu.
     *
     * Atrybut byłby krótszy, ale wprowadziłby zależność app/Cms → App\Policies,
     * a polityki uprawnień dotyczą App\Models\User. Rdzeń CMS-a ma nie wiedzieć
     * nic o reszcie aplikacji — inaczej wydzielenie go do paczki creospace/cms
     * przestanie być przeniesieniem katalogu.
     *
     * Automatyczne wykrywanie policies też nie zadziała: szuka ich dla modeli
     * z App\Models, a nasze są w App\Cms.
     */
    private function registerPolicies(): void
    {
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(MediaItem::class, MediaItemPolicy::class);
        Gate::policy(Menu::class, MenuPolicy::class);
        Gate::policy(Redirect::class, RedirectPolicy::class);
        Gate::policy(Submission::class, SubmissionPolicy::class);
    }
}
