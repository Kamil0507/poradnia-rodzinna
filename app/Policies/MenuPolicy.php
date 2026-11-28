<?php

declare(strict_types=1);

namespace App\Policies;

use App\Cms\Menus\Menu;
use App\Models\User;

/**
 * Redaktor układa pozycje menu, ale nie zakłada ani nie kasuje samych menu.
 *
 * Identyfikator menu jest wpięty w szablon (`<x-nav handle="main" />`),
 * więc usunięcie go wygasza nawigację na całej stronie — to zmiana
 * konfiguracji, nie treści.
 */
final class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Menu $menu): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Menu $menu): bool
    {
        return true;
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
