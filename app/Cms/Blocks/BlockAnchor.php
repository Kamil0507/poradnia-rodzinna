<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

/**
 * Kotwica bloku — identyfikator sekcji, do którego prowadzi odnośnik „#…".
 *
 * Pole jest wspólne dla wszystkich bloków i dokłada je Block::toFilamentBlock(),
 * więc żaden blok nie musi o nim pamiętać. Na froncie kotwica trafia do
 * otwierającego <section> bloku razem z tabindex="-1": samo przewinięcie
 * strony nie przenosi czytnika ekranu, a fokus na sekcji już tak.
 *
 * PIERWSZEŃSTWO. Część bloków ma identyfikator na stałe (Block::fixedAnchor():
 * #etr, #kroki, #formularz, #kontakt, #badania). Prowadzą do nich menu,
 * przyciski i pasek dostępności, więc identyfikator stały zawsze wygrywa:
 * w takim bloku pole jest wyłączone i pokazuje stałą wartość, a kotwica
 * wpisana mimo to w JSON jest na froncie pomijana.
 */
final class BlockAnchor
{
    public const FIELD = 'anchor';

    public const MAX_LENGTH = 60;

    /** Małe litery, cyfry i pojedyncze myślniki między nimi. */
    public const PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * Identyfikatory zajęte przez układ strony i widoki bloków.
     *
     * Stałe kotwice bloków dochodzą do tej listy z rejestru, a całe rodziny
     * identyfikatorów generowanych (sekcja-3-naglowek, nav-…, a11y-…) blokują
     * prefiksy niżej.
     */
    private const RESERVED = [
        'main', 'gora', 'menu-glowne', 'rozmiar-tekstu', 'website',
        'etr-label', 'etr-heading', 'lab-search', 'formularz-wynik',
    ];

    private const RESERVED_PREFIXES = ['sekcja-', 'nav-', 'a11y-', 'contact-'];

    public function __construct(private readonly BlockRegistry $registry) {}

    public function isReserved(string $anchor): bool
    {
        if (in_array($anchor, self::RESERVED, true)) {
            return true;
        }

        foreach ($this->registry->all() as $block) {
            if ($block->fixedAnchor() === $anchor) {
                return true;
            }
        }

        foreach (self::RESERVED_PREFIXES as $prefix) {
            if (str_starts_with($anchor, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** Czy wartość z JSON nadaje się na identyfikator na froncie. */
    public function isUsable(string $anchor): bool
    {
        return mb_strlen($anchor) <= self::MAX_LENGTH
            && preg_match(self::PATTERN, $anchor) === 1
            && ! $this->isReserved($anchor);
    }

    /**
     * Dokłada id i tabindex do otwierającego <section> wyrenderowanego bloku.
     *
     * Sekcja, która ma już własne id, zostaje bez zmian — to identyfikator
     * stały, a on ma pierwszeństwo. Blok, który nic nie wyrenderował albo
     * nie zaczyna się od <section>, też zostaje bez zmian.
     */
    public static function apply(string $html, string $anchor): string
    {
        return (string) preg_replace_callback(
            '/<section\b([^>]*)>/',
            static function (array $match) use ($anchor): string {
                if (preg_match('/\sid\s*=/', $match[1]) === 1) {
                    return $match[0];
                }

                return '<section id="'.e($anchor).'" tabindex="-1"'.$match[1].'>';
            },
            $html,
            1,
        );
    }

    public function field(Block $block): TextInput
    {
        $field = TextInput::make(self::FIELD)
            ->label('Kotwica (nieobowiązkowa)')
            ->columnSpanFull();

        if ($fixed = $block->fixedAnchor()) {
            return $field
                ->disabled()
                ->dehydrated(false)
                ->placeholder($fixed)
                ->helperText("Ten klocek ma stałą kotwicę #{$fixed}. Prowadzą do niej "
                    .'menu i przyciski, więc nie da się jej zmienić.');
        }

        return $field
            ->prefix('#')
            ->placeholder('teksty-etr')
            ->helperText('Krótka nazwa tej sekcji w adresie, na przykład „teksty-etr”. '
                .'Odnośnik „/dla-pacjenta#teksty-etr” przeniesie wtedy prosto tutaj. '
                .'Tylko małe litery bez polskich znaków, cyfry i myślniki. '
                .'Zostaw puste, jeśli nikt nie linkuje do tej sekcji.')
            ->maxLength(self::MAX_LENGTH)
            ->regex(self::PATTERN)
            ->validationMessages([
                'regex' => 'Kotwica może zawierać tylko małe litery bez polskich znaków, '
                    .'cyfry i pojedyncze myślniki, na przykład „teksty-etr”.',
            ])
            ->rule(fn (TextInput $component): Closure => function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                if (! is_string($value) || $value === '') {
                    return;
                }

                if ($this->isReserved($value)) {
                    $fail("Kotwica „{$value}” jest zarezerwowana dla serwisu. Wybierz inną nazwę.");

                    return;
                }

                if (self::countOnPage($component, $value) > 1) {
                    $fail("Kotwica „{$value}” jest już użyta w innym klocku na tej stronie. "
                        .'Każda sekcja musi mieć inną.');
                }
            });
    }

    /** Ile klocków tej samej strony ma wpisaną daną kotwicę. */
    private static function countOnPage(Component $component, string $anchor): int
    {
        $builder = $component;

        while ($builder !== null && ! $builder instanceof Builder) {
            $builder = $builder->getContainer()->getParentComponent();
        }

        if ($builder === null) {
            return 1;
        }

        return collect($builder->getRawState() ?? [])
            ->filter(fn (mixed $item): bool => is_array($item)
                && ($item['data'][self::FIELD] ?? null) === $anchor)
            ->count();
    }
}
