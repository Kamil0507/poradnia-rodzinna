<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

/** Gotowa do renderowania para: widok + dane. */
final readonly class RenderedBlock
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public string $type,
        public string $view,
        public array $data,
    ) {}
}
