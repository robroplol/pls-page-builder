<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Admins can open, edit and delete any page. Editors only their own.
 * Pages without an owner (user_id null) are admin-only.
 */
class PagePolicy
{
    public function before(User $user): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function view(User $user, Page $page): bool
    {
        return $this->owns($user, $page);
    }

    public function update(User $user, Page $page): bool
    {
        return $this->owns($user, $page);
    }

    public function delete(User $user, Page $page): bool
    {
        return $this->owns($user, $page);
    }

    private function owns(User $user, Page $page): bool
    {
        return $page->user_id !== null && $page->user_id === $user->id;
    }
}
