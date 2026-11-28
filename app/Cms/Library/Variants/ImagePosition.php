<?php

declare(strict_types=1);

namespace App\Cms\Library\Variants;

use Filament\Support\Contracts\HasLabel;

enum ImagePosition: string implements HasLabel
{
    case Left = 'left';
    case Right = 'right';

    public function getLabel(): string
    {
        return match ($this) {
            self::Left => 'Zdjęcie po lewej',
            self::Right => 'Zdjęcie po prawej',
        };
    }

    public function modifier(): string
    {
        return $this->value;
    }
}
