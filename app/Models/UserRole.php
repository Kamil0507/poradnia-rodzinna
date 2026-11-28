<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Role w panelu.
 *
 * Celowo dwie, a nie system uprawnień z checkboxami. Na stronie firmowej
 * realne podziały są dokładnie dwa: ktoś, kto prowadzi treść, i ktoś,
 * kto odpowiada za konfigurację serwisu. Każda dodatkowa rola wymaga
 * uzasadnienia realną potrzebą klienta, nie „a może kiedyś”.
 */
enum UserRole: string implements HasColor, HasLabel
{
    /** Pełny dostęp: treść, przekierowania, ustawienia, konta. */
    case Admin = 'admin';

    /** Treść serwisu: strony, media, menu, zgłoszenia. */
    case Editor = 'editor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Editor => 'Redaktor',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Admin => 'danger',
            self::Editor => 'info',
        };
    }

    /** Czy rola zarządza konfiguracją serwisu, a nie tylko treścią. */
    public function managesConfiguration(): bool
    {
        return $this === self::Admin;
    }
}
