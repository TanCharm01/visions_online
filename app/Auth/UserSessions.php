<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The user's signed-in sessions, kept in the sessions table (SESSION_DRIVER=database).
 * Used to sign other devices out after a password change or reset, and for the
 * "Sign out everywhere else" button. With other drivers there is nothing to list.
 */
class UserSessions
{
    /** Sign out every session of this user. Returns how many were ended. */
    public function endAll(User $user): int
    {
        return $this->enabled() ? $this->table()->where('user_id', $user->id)->delete() : 0;
    }

    /** Sign out every session of this user except the current one. */
    public function endOthers(User $user, string $currentId): int
    {
        return $this->enabled()
            ? $this->table()->where('user_id', $user->id)->where('id', '!=', $currentId)->delete()
            : 0;
    }

    public function countOthers(User $user, string $currentId): int
    {
        return $this->enabled()
            ? $this->table()->where('user_id', $user->id)->where('id', '!=', $currentId)->count()
            : 0;
    }

    private function enabled(): bool
    {
        return config('session.driver') === 'database';
    }

    private function table()
    {
        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'));
    }
}
