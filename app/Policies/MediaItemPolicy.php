<?php

declare(strict_types=1);

namespace App\Policies;

use App\Cms\Media\MediaItem;
use App\Models\User;

/**
 * Biblioteka mediów należy do redakcji w całości — razem z usuwaniem.
 *
 * Nieużywany plik to tylko zajęte miejsce, a nie zepsuty adres,
 * więc ryzyko pomyłki jest nieporównanie mniejsze niż przy stronach.
 */
final class MediaItemPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, MediaItem $mediaItem): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MediaItem $mediaItem): bool
    {
        return true;
    }

    public function delete(User $user, MediaItem $mediaItem): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}
