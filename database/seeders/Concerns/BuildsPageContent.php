<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

/**
 * Wspólne klocki do składania treści stron w seederach.
 *
 * Sześć seederów budowało ten sam kształt JSON-a własnymi kopiami tych
 * metod. Numer telefonu też był przepisany w każdym z nich — a to jedna
 * rzecz, która realnie się zmienia.
 */
trait BuildsPageContent
{
    /** Numer rejestracji. Jedno miejsce dla wszystkich stron. */
    protected const PHONE = '84 664 22 49';

    protected const ADDRESS = 'ul. Janusza Petera 3, 22-600 Tomaszów Lubelski';

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function block(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    /** @return array<string, mixed> */
    protected function phoneLink(string $label): array
    {
        return $this->urlLink($label, 'tel:'.preg_replace('/\s+/', '', self::PHONE));
    }

    /** @return array<string, mixed> */
    protected function urlLink(string $label, string $url): array
    {
        return [
            'type' => 'url',
            'page_id' => null,
            'url' => $url,
            'label' => $label,
            'new_tab' => false,
        ];
    }

    /**
     * Treść dla RichEditora: akapit i opcjonalna lista wypunktowana.
     *
     * @param  array<int, string>  $bullets
     * @return array<string, mixed>
     */
    protected function richText(string $paragraph, array $bullets = []): array
    {
        $content = [[
            'type' => 'paragraph',
            'content' => [['type' => 'text', 'text' => $paragraph]],
        ]];

        if ($bullets !== []) {
            $content[] = [
                'type' => 'bulletList',
                'content' => array_map(
                    fn (string $item): array => [
                        'type' => 'listItem',
                        'content' => [[
                            'type' => 'paragraph',
                            'content' => [['type' => 'text', 'text' => $item]],
                        ]],
                    ],
                    $bullets,
                ),
            ];
        }

        return ['type' => 'doc', 'content' => $content];
    }

    /**
     * Granatowy pasek z zachętą — domyka każdą podstronę.
     *
     * @return array<string, mixed>
     */
    protected function closingCta(string $heading, string $lead): array
    {
        return $this->block('cta', [
            'heading' => $heading,
            'lead' => $lead,
            'tone' => 'navy',
            'link' => $this->phoneLink('Zadzwoń: '.self::PHONE),
        ]);
    }
}
