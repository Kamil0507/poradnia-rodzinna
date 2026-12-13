<?php

declare(strict_types=1);

namespace App\Blocks;

use Filament\Support\Contracts\HasLabel;

/**
 * Stan zgodności strony z załącznikiem do ustawy o dostępności cyfrowej.
 *
 * Zdania mają brzmienie obowiązkowe (Warunki techniczne publikacji
 * deklaracji dostępności, wersja 2.0, wzór na gov.pl) i muszą być
 * odwzorowane wiernie, dlatego redakcja wybiera tylko wariant, a zdanie
 * składa kod. We wzorze na gov.pl wariant „częściowo zgodna” ma nazwę
 * ustawy dwa razy („do ustawy o dostępności cyfrowej z dnia … o dostępności
 * cyfrowej…”) — to pomyłka redakcyjna wzoru, warianty „w pełni zgodna”
 * i „niezgodna” jej nie mają, więc wszystkie trzy piszemy jak te dwa.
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
                .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej '
                .'stron internetowych i aplikacji mobilnych podmiotów publicznych.',
            self::Partial => 'Ta strona internetowa jest częściowo zgodna z załącznikiem do ustawy '
                .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej '
                .'stron internetowych i aplikacji mobilnych podmiotów publicznych z powodu '
                .$reason.' wymienionych poniżej.',
            self::None => 'Ta strona internetowa jest niezgodna z załącznikiem do ustawy '
                .'z dnia 4 kwietnia 2019 r. o dostępności cyfrowej stron internetowych '
                .'i aplikacji mobilnych podmiotów publicznych z powodu '
                .$reason.' wymienionych poniżej.',
        };
    }
}
