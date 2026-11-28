<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

/** Gotowa do renderowania para: widok + dane, plus ewentualne dane strukturalne. */
final readonly class RenderedBlock
{
    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>|null  $schema
     */
    public function __construct(
        public string $type,
        public string $view,
        public array $data,
        public ?array $schema = null,
    ) {}
}
