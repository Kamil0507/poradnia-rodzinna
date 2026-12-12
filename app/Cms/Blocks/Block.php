<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use Filament\Forms\Components\Builder\Block as FilamentBlock;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;

/**
 * Pojedynczy blok treści — JEDNO źródło prawdy dla panelu i frontendu.
 *
 * Blok wie: czym jest (type), jak się nazywa (label), jakie ma pola (schema),
 * jakiego widoku używa (view) i jak przygotować dane do renderowania (data).
 * Blok NIE renderuje HTML, nie zna bazy danych i nie zna requestu.
 */
abstract class Block
{
    /**
     * Identyfikator zapisywany w JSON.
     *
     * UWAGA: nigdy nie zmieniamy po wdrożeniu — to klucz w danych klienta.
     */
    abstract public function type(): string;

    /** Etykieta w pickerze bloków. */
    abstract public function label(): string;

    /**
     * Pola Filamenta tego bloku.
     *
     * @return array<int, Component>
     */
    abstract public function schema(): array;

    /**
     * Mapowanie surowego JSON na zmienne widoku Blade.
     *
     * To JEDYNY kontrakt między danymi a widokiem. Zmiana nazwy pola
     * dotyka tylko tej metody, nie wszystkich widoków.
     *
     * @return array<string, mixed>
     */
    abstract public function data(BlockData $data, BlockContext $context): array;

    /**
     * Nazwa widoku frontendu.
     *
     * Renderer stosuje kaskadę: najpierw widok projektu ('blocks.hero'),
     * a gdy go nie ma — widok core ('cms::blocks.hero').
     */
    public function view(): string
    {
        return 'blocks.'.$this->type();
    }

    /** Grupa w pickerze bloków. */
    public function group(): string
    {
        return 'Treść';
    }

    /**
     * Widok ze szkicem układu, pokazywany w panelu po najechaniu na blok.
     *
     * Ta sama kaskada co przy widoku frontu: najpierw wersja projektu
     * ('blocks.previews.hero'), a gdy jej nie ma — wersja core. Blok,
     * który szkicu nie ma, po prostu go nie pokazuje.
     */
    public function previewView(): string
    {
        return 'blocks.previews.'.$this->type();
    }

    public function icon(): string|Heroicon|null
    {
        return null;
    }

    /** Ile razy blok może wystąpić na jednej stronie (Hero → 1). */
    public function maxItems(): ?int
    {
        return null;
    }

    /**
     * Czy blok pokazuje coś na stronie.
     *
     * Blok bez treści (np. dane strukturalne) nie zajmuje pozycji
     * w dokumencie: nie dostaje h1 i nie przesuwa numeracji nagłówków
     * bloków, które widać.
     */
    public function rendersContent(): bool
    {
        return true;
    }

    /**
     * Identyfikator sekcji wpisany na stałe w widoku bloku albo null.
     *
     * Prowadzą do niego menu i przyciski (#kroki, #formularz), więc ma
     * pierwszeństwo przed kotwicą wpisaną przez redakcję — patrz BlockAnchor.
     */
    public function fixedAnchor(): ?string
    {
        return null;
    }

    /** Etykieta konkretnej instancji w zwiniętym bloku (np. treść nagłówka). */
    public function itemLabel(array $state): ?string
    {
        return null;
    }

    /**
     * Dane strukturalne bloku (Schema.org) albo null.
     *
     * Tylko blok wie, czym jest: FaqBlock to FAQPage, blok zespołu to lista
     * osób, a Hero nie jest niczym. Dlatego JSON-LD powstaje tutaj, a nie
     * w jednym wielkim budowniczym, który musiałby rozpoznawać typy bloków.
     *
     * @return array<string, mixed>|null
     */
    public function schemaOrg(BlockData $data, BlockContext $context): ?array
    {
        return null;
    }

    /**
     * Zgodność wstecz starych danych. Musi być idempotentna.
     *
     * Zasada: pola tylko DODAJEMY. Jeżeli naprawdę trzeba zmienić nazwę,
     * przepisujemy ją tutaj i jednorazowo komendą cms:blocks --fix.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function migrate(array $data): array
    {
        return $data;
    }

    /**
     * Przełożenie definicji na blok Filamenta.
     *
     * Zwinięty blok pokazuje nazwę rodzaju ORAZ treść nagłówka
     * („Baner powitalny · Opieka medyczna dla całej rodziny").
     * Sam nagłówek nie wystarcza: redakcja widzi wtedy listę zdań
     * i nie wie, który wiersz jest którym klockiem.
     */
    final public function toFilamentBlock(): FilamentBlock
    {
        $block = FilamentBlock::make($this->type())
            ->label(function (?array $state): string {
                $item = $state === null ? null : $this->itemLabel($state);

                return filled($item)
                    ? $this->label().' · '.$item
                    : $this->label();
            })
            // Kotwica jest wspólna dla wszystkich bloków, więc dokładamy ją
            // tutaj, a nie w schema() każdego z osobna.
            // Blok bez treści nie ma sekcji, do której kotwica mogłaby prowadzić.
            ->schema($this->rendersContent()
                ? [...$this->schema(), app(BlockAnchor::class)->field($this)]
                : $this->schema());

        if ($icon = $this->icon()) {
            $block->icon($icon);
        }

        if ($maxItems = $this->maxItems()) {
            $block->maxItems($maxItems);
        }

        return $block;
    }
}
