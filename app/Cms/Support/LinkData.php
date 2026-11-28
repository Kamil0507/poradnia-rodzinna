<?php

declare(strict_types=1);

namespace App\Cms\Support;

/** Link gotowy do wyrenderowania. Zawsze ma label i bezpieczny href. */
final readonly class LinkData
{
    public function __construct(
        public string $label,
        public string $href,
        public bool $newTab = false,
    ) {}

    public function target(): ?string
    {
        return $this->newTab ? '_blank' : null;
    }

    public function rel(): ?string
    {
        return $this->newTab ? 'noopener noreferrer' : null;
    }
}
