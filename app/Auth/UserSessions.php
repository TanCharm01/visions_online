<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Auth/UserSessions.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the session helpers endAll(), endOthers() and countOthers() over the
 *     sessions table.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the requirement to sign out other devices after a password
 *     change, which came from my security checklist review. I also reviewed, tested and
 *     debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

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
