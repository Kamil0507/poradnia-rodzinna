<?php

declare(strict_types=1);

namespace App\Cms\Redirects;

/** Gotowa odpowiedź przekierowania plus reguła, która ją wygenerowała. */
final readonly class ResolvedRedirect
{
    public function __construct(
        public string $url,
        public int $statusCode,
        public Redirect $rule,
    ) {}
}
