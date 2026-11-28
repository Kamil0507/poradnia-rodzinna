<?php

declare(strict_types=1);

namespace App\Cms\Redirects;

use Filament\Support\Contracts\HasLabel;

enum RedirectTarget: string implements HasLabel
{
    case Page = 'page';
    case Url = 'url';

    public function getLabel(): string
    {
        return match ($this) {
            self::Page => 'Strona w serwisie',
            self::Url => 'Adres zewnętrzny',
        };
    }
}
