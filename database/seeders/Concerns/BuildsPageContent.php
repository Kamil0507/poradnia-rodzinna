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

    /**
     * Jedna karta z wypunktowaniem — do list, które nie dzielą się
     * na kategorie (objawy, zakres świadczeń, przygotowanie do wizyty).
     *
     * @param  array<int, string>  $bullets
     * @return array<string, mixed>
     */
    protected function singleList(string $heading, string $lead, string $title, array $bullets, string $note = '', string $icon = 'clipboard'): array
    {
        return $this->block('list-cards', [
            'heading' => $heading,
            'lead' => $lead,
            'items' => [[
                'icon' => $icon,
                'title' => $title,
                'bullets' => implode("\n", $bullets),
                'note' => $note,
            ]],
        ]);
    }

    /**
     * Kilka kart z wypunktowaniem — do list podzielonych na kategorie.
     *
     * @param  array<string, array<int, string>>  $groups
     * @return array<string, mixed>
     */
    protected function groupedList(string $heading, string $lead, array $groups, string $icon = 'stethoscope'): array
    {
        return $this->block('list-cards', [
            'heading' => $heading,
            'lead' => $lead,
            'items' => array_map(
                fn (string $title, array $bullets): array => [
                    'icon' => $icon,
                    'title' => $title,
                    'bullets' => implode("\n", $bullets),
                    'note' => '',
                ],
                array_keys($groups),
                $groups,
            ),
        ]);
    }

    /**
     * Sekcja z samą prozą.
     *
     * @param  array<int, string>  $paragraphs
     * @return array<string, mixed>
     */
    protected function prose(string $heading, array $paragraphs, string $width = 'narrow'): array
    {
        return $this->block('prose', [
            'heading' => $heading,
            'text' => [
                'type' => 'doc',
                'content' => array_map(
                    fn (string $text): array => [
                        'type' => 'paragraph',
                        'content' => [['type' => 'text', 'text' => $text]],
                    ],
                    $paragraphs,
                ),
            ],
            'width' => $width,
        ]);
    }
}
