<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Cms\Pages\Page;
use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Edycja strony.
 *
 * Zapis dotyczy WYŁĄCZNIE szkicu (content). Żywa strona zmienia się dopiero
 * po „Opublikuj zmiany" — dzięki temu klient może pracować nad treścią
 * przez tydzień i nic nie wycieknie na produkcję.
 *
 * @property-read Page $record
 */
class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    /**
     * Ekran edycji na całą szerokość okna.
     *
     * Edytor bloków to siatka kafli. W domyślnej, wąskiej kolumnie
     * układały się w słupek i trzeba je było przewijać, choć na stronie
     * stoją obok siebie — a po prawej zostawało puste pole.
     */
    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Podgląd szkicu')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (): string => $this->record->previewUrl())
                ->openUrlInNewTab(),

            Action::make('publish')
                ->label('Opublikuj zmiany')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->visible(fn (): bool => $this->record->hasUnpublishedChanges())
                ->requiresConfirmation()
                ->modalHeading('Opublikować zmiany?')
                ->modalDescription('Od tej chwili odwiedzający zobaczą bieżącą wersję roboczą.')
                ->modalSubmitActionLabel('Opublikuj')
                ->action(function (): void {
                    $this->record->publish();

                    $this->refreshFormData(['status', 'published_at']);

                    Notification::make()
                        ->title('Zmiany opublikowane')
                        ->body('Strona '.$this->record->url().' pokazuje teraz bieżącą treść.')
                        ->success()
                        ->send();
                }),

            // Strony głównej nie da się skasować — witryna bez niej
            // przestaje działać, a przycisk „Usuń" obok reszty wygląda
            // jak każdy inny.
            DeleteAction::make()
                ->label('Usuń stronę')
                ->visible(fn (): bool => $this->record->slug !== (string) config('cms.home_slug'))
                ->modalDescription('Strona zniknie z witryny i z mapy strony. '
                    .'Tego nie da się cofnąć.'),
        ];
    }

    protected function getSavedNotification(): ?Notification
    {
        $message = $this->record->hasUnpublishedChanges()
            ? 'Szkic zapisany. Odwiedzający nadal widzą poprzednią wersję — kliknij „Opublikuj zmiany".'
            : 'Zapisano.';

        return Notification::make()
            ->title($message)
            ->success();
    }
}
