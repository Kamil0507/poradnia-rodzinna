<?php

declare(strict_types=1);

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Enums\Width;

/**
 * Nowa strona.
 *
 * Powstaje jako szkic. Publikacją zajmuje się akcja na ekranie edycji —
 * dzięki temu nie da się przypadkiem wypuścić pustej strony.
 */
class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    /** Ta sama szerokość co ekran edycji — patrz EditPage. */
    public function getMaxContentWidth(): Width
    {
        return Width::Full;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
