<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\GettingStarted;
use App\Http\Middleware\BlockSearchIndexing;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // Profil jest potrzebny, żeby użytkownik mógł sam włączyć 2FA
            // i wygenerować kody odzyskiwania.
            ->profile(isSimple: false)
            // Uwierzytelnianie dwuskładnikowe aplikacją (TOTP).
            // Filament ogranicza też próby logowania — domyślnie pięć,
            // więc osobnego throttlingu nie dokładamy.
            ->multiFactorAuthentication(
                AppAuthentication::make()
                    ->recoverable()
                    ->brandName(config('app.name')),
            )
            ->colors([
                'primary' => Color::Amber,
            ])
            // Grupy w menu bocznym. Redakcja ma na wierzchu to, co zmienia
            // co tydzień; rzeczy techniczne siedzą niżej, osobno.
            ->navigationGroups([
                NavigationGroup::make('Treść strony'),
                NavigationGroup::make('Skrzynka'),
                NavigationGroup::make('Ustawienia'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            // Zamiast domyślnego kafelka Filamenta z numerem wersji
            // i linkami na GitHuba: krótka ściągawka dla osoby, która wchodzi
            // tu raz na miesiąc zmienić numer telefonu.
            ->widgets([
                GettingStarted::class,
                AccountWidget::class,
            ])
            // Szkice układu bloków w liście „Dodaj klocek". Wstrzykiwane
            // hookiem, bo to dodatek do gotowego ekranu Filamenta, a nie
            // nasz własny widok.
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => view('cms::filament.block-previews')->render(),
            )
            ->middleware([
                // Panel nie należy do grupy web, a robots.txt go nie blokuje.
                BlockSearchIndexing::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
