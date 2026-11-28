<?php

declare(strict_types=1);

namespace App\Cms\Blocks;

use RuntimeException;

final class UnknownBlockException extends RuntimeException
{
    public static function forType(string $type): self
    {
        return new self(
            "Nieznany typ bloku [{$type}]. Zarejestruj jego klasę w config/cms.php ".
            'albo usuń blok z treści strony.'
        );
    }
}
