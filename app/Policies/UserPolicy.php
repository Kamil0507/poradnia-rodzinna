<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\UserRole;

/**
 * Kontami zarządza wyłącznie administrator.
 *
 * Dwa zabezpieczenia przed zamknięciem się na zewnątrz panelu:
 * nie można usunąć samego siebie ani ostatniego administratora.
 */
final class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        if (! $user->isAdmin()) {
            return false;
        }

        if ($user->is($model)) {
            return false;
        }

        return ! $this->isLastAdmin($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }

    private function isLastAdmin(User $model): bool
    {
        if (! $model->isAdmin()) {
            return false;
        }

        return User::query()->where('role', UserRole::Admin)->count() <= 1;
    }
}
