<?php

declare(strict_types=1);

namespace App\Policies;

use App\Cms\Forms\Submission;
use App\Models\User;

/**
 * Zgłoszenia z formularza czyta redakcja — to ona odpisuje klientom.
 *
 * Nikt ich nie tworzy ani nie edytuje: przychodzą z zewnątrz i mają zostać
 * dokładnie takie, jakie przyszły.
 */
final class SubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Submission $submission): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Submission $submission): bool
    {
        return false;
    }

    public function delete(User $user, Submission $submission): bool
    {
        return true;
    }

    public function deleteAny(User $user): bool
    {
        return true;
    }
}
