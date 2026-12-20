<?php

declare(strict_types=1);

namespace App\Cms\Settings;

/**
 * Jedna pozycja w pasie nad stopką: projekt dofinansowany ze środków UE.
 *
 * Każdy projekt ma własne zestawienie znaków (program FERS ma inne niż
 * FEnIKS) i własną klauzulę, dlatego pas jest listą, a nie jednym polem.
 */
final readonly class FundingItem
{
    /**
     * @param  array{url: string, label: string}|null  $link
     */
    public function __construct(
        public ?string $text,
        public ?array $link,
        public ?int $imageId,
    ) {}

    /**
     * Pozycja bez tekstu i bez logotypów nie ma czego pokazać, więc null.
     */
    public static function make(mixed $text, mixed $url, mixed $label, mixed $imageId): ?self
    {
        $text = self::clean($text);
        $imageId = is_numeric($imageId) ? (int) $imageId : null;

        if ($text === null && $imageId === null) {
            return null;
        }

        return new self($text, self::link(self::clean($url), self::clean($label)), $imageId);
    }

    /**
     * Bez etykiety albo bez adresu nie ma czego renderować: link z pustym
     * tekstem jest dla czytnika ekranu pozycją bez nazwy.
     *
     * Ta sama whitelista schematów co w treści: bez niej pole w panelu
     * byłoby miejscem na javascript: w każdej podstronie.
     *
     * @return array{url: string, label: string}|null
     */
    private static function link(?string $url, ?string $label): ?array
    {
        if ($url === null || $label === null) {
            return null;
        }

        if (preg_match('#^(https?://|/|\#)#i', $url) !== 1) {
            return null;
        }

        return ['url' => $url, 'label' => $label];
    }

    private static function clean(mixed $value): ?string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return $value === '' ? null : $value;
    }
}
