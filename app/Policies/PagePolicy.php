<?php

declare(strict_types=1);

namespace App\Policies;

use App\Cms\Pages\Page;
use App\Models\User;

/**
 * Strony to treść — redaktor prowadzi je samodzielnie.
 *
 * Usuwanie zostaje przy administratorze: skasowana strona to natychmiastowe
 * 404 dla każdego, kto ma do niej link, i utrata pozycji w wyszukiwarce.
 * Redaktor, który chce ją wycofać, przestawia status na „Szkic”.
 */
final class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Page $page): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Page $page): bool
    {
        return true;
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
