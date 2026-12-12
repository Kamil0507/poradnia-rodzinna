<?php

declare(strict_types=1);

namespace App\Blocks;

use Filament\Support\Contracts\HasLabel;

/**
 * Stan zgodności strony z załącznikiem do ustawy o dostępności cyfrowej.
 *
 * Zdania mają brzmienie obowiązkowe (Warunki techniczne publikacji
 * deklaracji dostępności, wersja 2.0) i muszą być odwzorowane wiernie,
 * dlatego redakcja wybiera tylko wariant, a zdanie składa kod.
 * Różnice między wariantami („ustawy o dostępności cyfrowej z dnia"
 * w dwóch pierwszych, samo „ustawy z dnia" w trzecim) pochodzą ze wzoru.
 */
enum ComplianceStatus: string implements HasLabel
{
    case Full = 'full';
    case Partial = 'partial';
    case None = 'none';

    public function getLabel(): string
    {
        return match ($this) {
            self::Full => 'W pełni zgodna',
            self::Partial => 'Częściowo zgodna',
            self::None => 'Niezgodna',
        };
    }

    /**
     * Obowiązkowe zdanie o stanie zgodności.
     *
     * @param  string  $reason  „niezgodności", „wyłączeń" albo „niezgodności i wyłączeń"
     */
    public function statement(string $reason): string
    {
        return match ($this) {
            self::Full => 'Ta strona internetowa jest w pełni zgodna z załącznikiem do ustawy '
                .'o dostępności cyfrowej z dnia 4 kwietnia 2019 r. o dostępności cyfrowej '
                .'stron internetowych i aplikacji mobilnych podmiotów publicznych.',
            self::Partial => 'Ta strona internetowa jest częściowo zgodna z załącznikiem do ustawy '
                .'o dostępności cyfrowej z dnia 4 kwietnia 2019 r. o dostępności cyfrowej '
                .'stron internetowych i aplikacji mobilnych podmiotów publicznych z powodu '
                .$reason.' wymienionych poniżej.',
            self::None => 'Ta strona internetowa jest niezgodna z załącznikiem do ustawy '
                .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych '
                .'i aplikacji mobilnych podmiotów publicznych z powodu '
                .$reason.' wymienionych poniżej.',
        };
    }
}
