<?php

declare(strict_types=1);

namespace App\Policies;

use App\Cms\Redirects\Redirect;
use App\Models\User;

/**
 * Przekierowania to konfiguracja SEO, nie treść — tylko administrator.
 *
 * Błędna reguła potrafi po cichu przekierować działający adres albo zrobić
 * pętlę. Redaktor i tak ich nie potrzebuje: te, które powstają przy zmianie
 * sluga, tworzą się same.
 */
final class RedirectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Redirect $redirect): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Redirect $redirect): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Redirect $redirect): bool
    {
        return $user->isAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
