<?php

declare(strict_types=1);

namespace App\Cms\Support;

use Filament\Support\Contracts\HasLabel;

enum LinkType: string implements HasLabel
{
    case Page = 'page';
    case Url = 'url';

    public function getLabel(): string
    {
        return match ($this) {
            self::Page => 'Podstrona tej witryny',
            self::Url => 'Inny adres',
        };
    }
}
