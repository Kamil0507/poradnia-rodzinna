<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use Filament\Forms\Components\Builder\Block as FilamentBlock;

/**
 * Mapa: type -> definicja bloku.
 *
 * Zrodlem prawdy jest config/cms.php. Panel bierze stad schematy,
 * frontend bierze stad widoki. Jedna lista, nie dwie.
 */
final class BlockRegistry
{
    /** @var array<string, Block> */
    private array $blocks = [];

    /** @param iterable<Block> $blocks */
    public function __construct(iterable $blocks = [])
    {
        foreach ($blocks as $block) {
            $this->add($block);
        }
    }

    public function add(Block $block): self
    {
        // Pozniejszy wpis w configu nadpisuje wczesniejszy pod tym samym
        // typem - tak projekt podmienia blok core na wlasny.
        $this->blocks[$block->type()] = $block;

        return $this;
    }

    public function has(string $type): bool
    {
        return isset($this->blocks[$type]);
    }

    public function get(string $type): ?Block
    {
        return $this->blocks[$type] ?? null;
    }

    /** @return array<string, Block> */
    public function all(): array
    {
        return $this->blocks;
    }

    /**
     * Bloki Filamenta pogrupowane dla pickera.
     *
     * @return array<string, array<int, FilamentBlock>>
     */
    public function toFilamentBlocks(): array
    {
        $grouped = [];

        foreach ($this->blocks as $block) {
            $grouped[$block->group()][] = $block->toFilamentBlock();
        }

        return $grouped;
    }
}
