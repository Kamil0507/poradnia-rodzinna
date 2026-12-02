<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Cms\Pages\Page;
use App\Filament\Resources\MediaItems\MediaItemResource;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Pages\PageResource;
use Filament\Widgets\Widget;

/**
 * Ekran powitalny panelu.
 *
 * Zastępuje domyślny kafelek Filamenta z numerem wersji i linkami do
 * dokumentacji na GitHubie. Panel prowadzi rejestracja przychodni,
 * a nie programista — pierwsze, co widzi po zalogowaniu, ma odpowiadać
 * na pytanie „co ja tu właściwie mogę zrobić".
 */
class GettingStarted extends Widget
{
    protected string $view = 'filament.widgets.getting-started';

    protected static ?int $sort = -3;

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<int, array{title: string, text: string, url: string, action: string}>
     */
    public function getCards(): array
    {
        return [
            [
                'title' => 'Treść stron',
                'text' => 'Strona składa się z gotowych klocków: baner, kafelki, '
                    .'dane kontaktowe. Dokładasz klocek, wpisujesz tekst, '
                    .'przeciągasz w inne miejsce. Układu i kolorów nie trzeba ustawiać '
                    .'— są już wybrane.',
                'url' => PageResource::getUrl(),
                'action' => 'Przejdź do stron',
            ],
            [
                'title' => 'Zdjęcia',
                'text' => 'Najpierw wgrywasz zdjęcie tutaj i opisujesz je jednym zdaniem, '
                    .'a potem wybierasz je w dowolnym miejscu na stronie. '
                    .'To samo zdjęcie możesz wstawić wiele razy.',
                'url' => MediaItemResource::getUrl(),
                'action' => 'Przejdź do zdjęć',
            ],
            [
                'title' => 'Menu',
                'text' => 'Pozycje w górnym pasku i w stopce. Kolejność zmieniasz '
                    .'przeciąganiem, pozycję można wsunąć pod inną jako podpunkt.',
                'url' => MenuResource::getUrl(),
                'action' => 'Przejdź do menu',
            ],
        ];
    }

    /** Ile stron czeka na opublikowanie zmian. */
    public function getUnpublishedCount(): int
    {
        return Page::query()
            ->get()
            ->filter(fn (Page $page): bool => $page->hasUnpublishedChanges())
            ->count();
    }

    public function getPagesUrl(): string
    {
        return PageResource::getUrl();
    }
}
