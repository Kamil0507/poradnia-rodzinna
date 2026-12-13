<?php

declare(strict_types=1);

namespace App\Cms\Menus;

/**
 * Pozycja menu gotowa do wyrenderowania.
 *
 * Widok nie liczy niczego sam — dostaje adres, etykietę i informację,
 * czy pozycja odpowiada bieżącej stronie (również przez któreś z dzieci).
 */
final readonly class MenuNode
{
    /** @param array<int, self> $children */
    public function __construct(
        public string $label,
        public string $href,
        public bool $newTab,
        public bool $isActive,
        public array $children = [],
        public bool $isAncestor = false,
    ) {}

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /**
     * Czy pozycja prowadzi do bieżącej strony, do strony nadrzędnej wobec
     * niej (PageHierarchy) albo zawiera taką pozycję.
     */
    public function isCurrentTrail(): bool
    {
        if ($this->isActive || $this->isAncestor) {
            return true;
        }

        foreach ($this->children as $child) {
            if ($child->isCurrentTrail()) {
                return true;
            }
        }

        return false;
    }

    public function target(): ?string
    {
        return $this->newTab ? '_blank' : null;
    }

    public function rel(): ?string
    {
        return $this->newTab ? 'noopener noreferrer' : null;
    }
}
