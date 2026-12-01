<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use App\Cms\Pages\Page;

/**
 * Kontekst bloku w dokumencie.
 *
 * Istnieje po to, żeby administrator NIE wybierał poziomu nagłówka.
 * Semantyka wynika z pozycji bloku, nie z pola w panelu.
 */
final readonly class BlockContext
{
    public function __construct(
        public int $index,
        public int $total,
        public ?Page $page = null,
    ) {}

    public function isFirst(): bool
    {
        return $this->index === 0;
    }

    public function isLast(): bool
    {
        return $this->index === $this->total - 1;
    }

    /** Pierwszy blok na stronie dostaje h1, pozostałe h2. */
    public function headingLevel(): string
    {
        return $this->isFirst() ? 'h1' : 'h2';
    }

    /**
     * Poziom dla nagłówków WEWNĄTRZ bloku — zawsze o jeden niżej niż jego
     * własny, żeby lista pytań czy kart nie przerywała struktury dokumentu.
     */
    public function subHeadingLevel(): string
    {
        return $this->isFirst() ? 'h2' : 'h3';
    }
}
