<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Policies/PortfolioPhotoPolicy.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the authorization policy methods.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove who may view, pay, manage, cancel or review what: the
 *     access-control rules. I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Policies;

use App\Models\PortfolioPhoto;
use App\Models\User;

/** A stylist removes only her own portfolio photos. */
class PortfolioPhotoPolicy
{
    public function delete(User $user, PortfolioPhoto $photo): bool
    {
        return $user->isStylist() && $user->stylist !== null && $photo->stylist_id === $user->stylist->id;
    }
}
