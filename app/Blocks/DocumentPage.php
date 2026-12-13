<?php

declare(strict_types=1);

namespace App\Blocks;

use App\Cms\Blocks\BlockAnchor;
use App\Cms\Blocks\RenderedBlock;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Strona dokumentu: deklaracja dostępności, polityka prywatności, RODO,
 * prawa pacjenta, postępowania.
 *
 * Takie strony czyta się od góry do dołu, często w poszukiwaniu jednego
 * punktu, więc dostają układ dokumentu: kolumnę tekstu o długości wiersza
 * do czytania, spis treści „Na tej stronie” i mniejsze, dokumentowe
 * nagłówki. Redakcja niczego nie przełącza — układ wynika z bloków:
 *
 * - strona z deklaracją dostępności zawsze jest dokumentem,
 * - strona, która ma tylko nagłówek strony, teksty, karty z wypunktowaniem
 *   i wezwania do działania, a tekstów co najmniej dwa, też. Podstrona
 *   poradni ma jeszcze FAQ i kafelki, więc tu nie trafia.
 *
 * Spis treści powstaje z danych bloków, a nie z gotowego HTML-a: nagłówek
 * sekcji zna blok (heading + headingId), a deklaracja podaje listę swoich
 * sekcji w 'outline'. Kotwice są ze sluga nagłówka, a nie z pozycji
 * („sekcja-3-naglowek”), więc link do „#twoje-prawa” przetrwa przestawienie
 * bloków. Identyfikatory a11y-* deklaracji zostają nietknięte.
 */
final class DocumentPage
{
    public const string TOC_HEADING_ID = 'na-tej-stronie';

    private const string STATEMENT = 'accessibility-statement';

    private const string PAGE_HEADER = 'page-header';

    /** Bloki, z których może się składać strona dokumentu. */
    private const array DOCUMENT_TYPES = ['page-header', 'prose', 'list-cards', 'cta', 'structured-data'];

    /** Bloki, których nagłówki trafiają do spisu treści. */
    private const array OUTLINE_TYPES = ['prose', 'list-cards'];

    /**
     * @param  Collection<int, RenderedBlock>  $header
     * @param  Collection<int, RenderedBlock>  $body
     * @param  array<int, array{id: string, title: string}>  $outline
     */
    private function __construct(
        public readonly Collection $header,
        public readonly Collection $body,
        public readonly array $outline,
    ) {}

    /**
     * Układ dokumentu dla tej listy bloków albo null, gdy to zwykła strona.
     *
     * @param  Collection<int, RenderedBlock>  $blocks
     */
    public static function from(Collection $blocks): ?self
    {
        if (! self::isDocument($blocks)) {
            return null;
        }

        $taken = self::takenIds($blocks);
        $header = collect();
        $body = collect();
        $outline = [];

        foreach ($blocks->values() as $index => $block) {
            if ($index === 0 && $block->type === self::PAGE_HEADER) {
                $header->push($block);

                continue;
            }

            if ($block->type === self::STATEMENT) {
                [$statementHeader, $block] = self::splitStatement($block);

                if ($statementHeader !== null) {
                    $header->push($statementHeader);
                }

                foreach ($block->data['outline'] ?? [] as $entry) {
                    $outline[] = $entry;
                }
            }

            if (in_array($block->type, self::OUTLINE_TYPES, true) && self::headingOf($block) !== '') {
                $block = self::withHeadingId($block, self::uniqueSlug(self::headingOf($block), $taken));
                $outline[] = ['id' => $block->data['headingId'], 'title' => self::headingOf($block)];
            }

            $body->push($block);
        }

        return new self($header, $body, $outline);
    }

    /** Spis treści ma sens dopiero od dwóch sekcji. */
    public function hasOutline(): bool
    {
        return count($this->outline) >= 2;
    }

    /** @param  Collection<int, RenderedBlock>  $blocks */
    private static function isDocument(Collection $blocks): bool
    {
        $types = $blocks->pluck('type');

        if ($types->contains(self::STATEMENT)) {
            return true;
        }

        return $types->first() === self::PAGE_HEADER
            && $types->diff(self::DOCUMENT_TYPES)->isEmpty()
            && $types->filter(fn (string $type): bool => $type === 'prose')->count() >= 2;
    }

    /**
     * Deklaracja na początku strony ma tytuł h1 — wtedy jej tytuł i wstęp
     * idą do nagłówka strony (wygląd page-header), a sekcje do kolumny
     * tekstu. Gdy nad deklaracją stoi nagłówek strony, zostaje w całości.
     *
     * @return array{0: ?RenderedBlock, 1: RenderedBlock}
     */
    private static function splitStatement(RenderedBlock $block): array
    {
        if (($block->data['tags']['title'] ?? null) !== 'h1') {
            return [null, $block];
        }

        $header = new RenderedBlock(
            type: $block->type,
            view: 'blocks.partials.accessibility-statement-header',
            data: $block->data,
        );

        $body = new RenderedBlock(
            type: $block->type,
            view: $block->view,
            data: [...$block->data, 'withHeader' => false],
            schema: $block->schema,
            anchor: $block->anchor,
        );

        return [$header, $body];
    }

    private static function headingOf(RenderedBlock $block): string
    {
        $heading = $block->data['heading'] ?? '';

        return is_string($heading) ? trim($heading) : '';
    }

    private static function withHeadingId(RenderedBlock $block, string $id): RenderedBlock
    {
        return new RenderedBlock(
            type: $block->type,
            view: $block->view,
            data: [...$block->data, 'headingId' => $id],
            schema: $block->schema,
            anchor: $block->anchor,
        );
    }

    /**
     * Identyfikatory, których slug nie może powtórzyć: kotwice sekcji od
     * redakcji, sekcje deklaracji, nagłówek spisu treści i stałe elementy
     * układu (BlockAnchor::isUsable odrzuca zarezerwowane).
     *
     * @param  Collection<int, RenderedBlock>  $blocks
     * @return array<string, true>
     */
    private static function takenIds(Collection $blocks): array
    {
        $taken = [self::TOC_HEADING_ID => true, self::TOC_HEADING_ID.'-mobile' => true];

        foreach ($blocks as $block) {
            if ($block->anchor !== null) {
                $taken[$block->anchor] = true;
            }

            foreach ($block->data['outline'] ?? [] as $entry) {
                $taken[$entry['id']] = true;
            }
        }

        return $taken;
    }

    /** @param  array<string, true>  $taken */
    private static function uniqueSlug(string $heading, array &$taken): string
    {
        $base = Str::slug(Str::limit($heading, BlockAnchor::MAX_LENGTH - 4, ''), language: 'pl');

        if ($base === '' || ! app(BlockAnchor::class)->isUsable($base)) {
            $base = 'czesc'.($base === '' ? '' : '-'.$base);
        }

        $slug = $base;

        for ($suffix = 2; isset($taken[$slug]); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        $taken[$slug] = true;

        return $slug;
    }
}
