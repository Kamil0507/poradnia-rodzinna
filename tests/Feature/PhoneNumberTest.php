<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Blocks\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Jedna postać adresu tel: w całym serwisie, niezależnie od tego,
 * jak redakcja wpisała numer.
 */
final class PhoneNumberTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function numeryProvider(): array
    {
        return [
            'ze spacjami' => ['84 664 22 49', 'tel:+48846642249'],
            'z myślnikami' => ['84-664-22-49', 'tel:+48846642249'],
            'z nawiasem' => ['(84) 664 22 49', 'tel:+48846642249'],
            'z +48' => ['+48 84 664 22 49', 'tel:+48846642249'],
            'z 0048' => ['0048 84 664 22 49', 'tel:+48846642249'],
            'z 48 bez plusa' => ['48 846 642 249', 'tel:+48846642249'],
            'zagraniczny z plusem' => ['+49 30 1234567', 'tel:+49301234567'],
            'krótki numer alarmowy' => ['112', 'tel:112'],
        ];
    }

    #[DataProvider('numeryProvider')]
    public function test_numer_daje_adres_tel_z_kierunkowym_kraju(string $wpisany, string $oczekiwany): void
    {
        $this->assertSame($oczekiwany, PhoneNumber::telHref($wpisany));
    }

    public function test_tekst_bez_cyfr_nie_daje_odnosnika(): void
    {
        $this->assertNull(PhoneNumber::telHref(''));
        $this->assertNull(PhoneNumber::telHref('brak'));
    }

    public function test_numer_znaleziony_w_tekscie_ma_ten_sam_adres(): void
    {
        $numer = PhoneNumber::find('Rejestracja telefoniczna: 84-664-22-49 (pn–pt)');

        $this->assertSame('84-664-22-49', $numer?->number);
        $this->assertSame('tel:+48846642249', $numer?->href());
    }
}
