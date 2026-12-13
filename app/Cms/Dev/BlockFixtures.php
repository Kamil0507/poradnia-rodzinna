<?php

declare(strict_types=1);

namespace App\Cms\Dev;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockAnchor;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\ModalTableSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Component;
use Throwable;

/**
 * Skrajne dane dla każdego bloku, wygenerowane z jego schematu w panelu.
 *
 * Dane nie są spisane ręcznie dla każdego bloku, tylko powstają z pól
 * Filamenta (TextInput, Repeater, LinkField, RichEditor…). Dzięki temu
 * nowy blok dopisany do config/cms.php od razu trafia do testu odporności
 * i do podglądu stresowego, bez dopisywania mu fikstur.
 *
 * Warianty:
 *  - minimum  — tylko pola wymagane, repeatery z minimalną liczbą pozycji,
 *  - maximum  — wszystkie pola, polskie znaki i HTML do escapowania,
 *  - long     — bardzo długie słowa, adresy e-mail i URL, długie tytuły,
 *  - items-N  — wszystkie pola i dokładnie N pozycji w każdym repeaterze.
 *
 * Obrazy zostają puste: fikstury nie sięgają do biblioteki mediów, a blok
 * bez zdjęcia też musi się poprawnie wyrenderować.
 */
final class BlockFixtures
{
    public const LONG_WORD = 'Konstantynopolitańczykowianeczka';

    public const LONG_EMAIL = 'rejestracja.poradni.specjalistycznych.tomaszow.lubelski@poradniarodzinna-przyklad.eu';

    public const LONG_URL = 'https://poradniarodzinna-przyklad.eu/bardzo/dluga/sciezka/do/dokumentu/regulamin-swiadczen-zdrowotnych-2026.pdf';

    /** Tekst, który musi trafić na stronę jako tekst, a nie jako znaczniki. */
    public const HTML = '<script>alert("x")</script> & „cudzysłów” <b>pogrubienie</b>';

    /** Liczby pozycji w repeaterach, które sprawdzamy dla każdego bloku. */
    public const ITEM_COUNTS = [1, 2, 3, 4, 5, 7];

    /** @return array<int, string> */
    public static function variants(): array
    {
        return ['minimum', 'maximum', 'long', ...array_map(
            static fn (int $count): string => 'items-'.$count,
            self::ITEM_COUNTS,
        )];
    }

    /**
     * Dane bloku dla wariantu — w postaci, w jakiej panel zapisuje je w JSON.
     *
     * @return array<string, mixed>
     */
    public function data(Block $block, string $variant): array
    {
        $count = str_starts_with($variant, 'items-') ? (int) substr($variant, 6) : null;

        return $this->fields($block->schema(), $variant, $count);
    }

    /**
     * @param  array<int, mixed>  $components
     * @return array<string, mixed>
     */
    private function fields(array $components, string $variant, ?int $count): array
    {
        $data = [];

        foreach ($components as $component) {
            if (! $component instanceof Component) {
                continue;
            }

            if ($component instanceof Field) {
                $name = $component->getName();

                if ($name === BlockAnchor::FIELD) {
                    continue;
                }

                $value = $this->value($component, $variant, $count);

                if ($value !== null) {
                    $data[$name] = $value;
                }

                continue;
            }

            $children = $this->children($component);
            $statePath = $component->getStatePath(false);

            // Fieldset z własną ścieżką stanu to pole złożone (LinkField,
            // ImageField) — zapisuje się jako zagnieżdżona tablica.
            if (filled($statePath)) {
                $value = $this->composite($children, $variant);

                if ($value !== null) {
                    $data[$statePath] = $value;
                }

                continue;
            }

            // Sekcje, grupy i fieldsety bez ścieżki tylko układają pola.
            $data = [...$data, ...$this->fields($children, $variant, $count)];
        }

        return $data;
    }

    /**
     * Pole złożone: odnośnik albo obraz.
     *
     * @param  array<int, mixed>  $children
     * @return array<string, mixed>|null
     */
    private function composite(array $children, string $variant): ?array
    {
        $names = array_map(
            static fn (mixed $child): ?string => $child instanceof Field ? $child->getName() : null,
            $children,
        );

        // Obraz: bez pliku w bibliotece mediów zostaje pusty.
        if (in_array('media_id', $names, true)) {
            return null;
        }

        if (in_array('url', $names, true) && in_array('label', $names, true)) {
            if ($variant === 'minimum') {
                return null;
            }

            return [
                'type' => 'url',
                'page_id' => null,
                'url' => $variant === 'long' ? self::LONG_URL : 'https://example.com/umow-wizyte',
                'label' => $this->text('Umów wizytę w poradni', $variant),
                'new_tab' => $variant !== 'maximum',
            ];
        }

        return null;
    }

    private function value(Field $field, string $variant, ?int $count): mixed
    {
        $required = $this->safely(fn (): bool => $field->isRequired(), false);

        if ($variant === 'minimum' && ! $required && ! $field instanceof Repeater) {
            return null;
        }

        return match (true) {
            $field instanceof Repeater => $this->repeater($field, $variant, $count),
            $field instanceof ModalTableSelect => null,
            $field instanceof Toggle => $variant !== 'minimum',
            $field instanceof ToggleButtons, $field instanceof Select => $this->option($field),
            $field instanceof TagsInput => [$this->text('Tomaszów Lubelski', $variant), 'Krynice'],
            $field instanceof DatePicker => '2026-12-12',
            $field instanceof TimePicker => '08:00',
            $field instanceof RichEditor => $this->richText($variant),
            $field instanceof Textarea => $this->multiline($field->getName(), $variant),
            $field instanceof TextInput => $this->input($field, $variant),
            default => null,
        };
    }

    /** @return array<int, mixed>|null */
    private function repeater(Repeater $repeater, string $variant, ?int $count): ?array
    {
        $min = (int) ($this->safely(fn (): ?int => $repeater->getMinItems(), null) ?? 0);
        $max = $this->safely(fn (): ?int => $repeater->getMaxItems(), null);
        $items = match (true) {
            $count !== null => $count,
            $variant === 'minimum' => $min,
            default => 3,
        };

        if ($max !== null) {
            $items = min($items, $max);
        }

        $items = max($items, $variant === 'minimum' ? $min : 0);

        if ($items === 0) {
            return $variant === 'minimum' ? null : [];
        }

        if ($repeater->isSimple()) {
            $field = $repeater->getSimpleField();

            return array_map(
                fn (int $index): mixed => $field instanceof Field
                    ? $this->value($field, $variant === 'minimum' ? 'maximum' : $variant, null)
                    : null,
                range(1, $items),
            );
        }

        $children = $this->children($repeater);

        return array_map(
            // Pozycja repeatera ma wszystkie pola także w wariancie
            // minimum — pusta pozycja nie jest „minimalną treścią”.
            fn (int $index): array => $this->fields($children, $variant === 'minimum' ? 'maximum' : $variant, null),
            range(1, $items),
        );
    }

    private function option(Field $field): mixed
    {
        $options = $this->safely(fn (): array => $field->getOptions(), []);
        $keys = array_keys($options);

        if ($keys === []) {
            return null;
        }

        $multiple = $this->safely(fn (): bool => $field->isMultiple(), false);
        $key = $keys[0] instanceof BackedEnum ? $keys[0]->value : $keys[0];

        return $multiple ? array_slice($keys, 0, 2) : $key;
    }

    private function input(TextInput $field, string $variant): string
    {
        $name = $field->getName();
        $type = $this->safely(fn (): string => $field->getType(), 'text');

        return match (true) {
            $type === 'email' || str_contains($name, 'email') => $variant === 'long' ? self::LONG_EMAIL : 'rejestracja@example.com',
            $type === 'url' || str_ends_with($name, 'url') => $variant === 'long' ? self::LONG_URL : 'https://example.com/',
            $type === 'tel' || str_contains($name, 'phone') || str_contains($name, 'telephone') => '84 664 22 49',
            default => $this->text('Poradnia Chorób Płuc – Pulmonologiczna', $variant),
        };
    }

    private function multiline(string $name, string $variant): string
    {
        $lines = [
            $this->text('Zażółć gęślą jaźń — pierwsza pozycja', $variant),
            $this->text('Druga pozycja z dłuższym opisem, który zawija się do kolejnej linii', $variant),
            'Trzecia',
        ];

        return implode("\n", $lines);
    }

    /** @return array<string, mixed> */
    private function richText(string $variant): array
    {
        return [
            'type' => 'doc',
            'content' => [
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $this->text('Pierwszy akapit treści.', $variant)]]],
                ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Drugi akapit.']]],
            ],
        ];
    }

    private function text(string $base, string $variant): string
    {
        return match ($variant) {
            'long' => $base.' '.self::LONG_WORD.self::LONG_WORD,
            'maximum' => $base.' '.self::HTML,
            default => $base,
        };
    }

    /** @return array<int, mixed> */
    private function children(Component $component): array
    {
        $children = $this->safely(fn (): mixed => $component->getDefaultChildComponents(), []);

        return is_array($children) ? $children : [];
    }

    /**
     * Pole w panelu bywa zależne od kontekstu formularza (closure z $get).
     * Poza formularzem przyjmujemy wartość domyślną zamiast wyjątku.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @param  T  $default
     * @return T
     */
    private function safely(callable $callback, mixed $default): mixed
    {
        try {
            return $callback();
        } catch (Throwable) {
            return $default;
        }
    }
}
