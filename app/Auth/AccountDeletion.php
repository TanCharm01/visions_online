<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Auth/AccountDeletion.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the AccountDeletion service: blocker() checks and delete() inside a
 *     transaction.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the rule that an account with open or paid bookings cannot
 *     be deleted, what is anonymised versus removed, and the privacy wording. I also reviewed,
 *     tested and debugged this file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Auth;

use App\Models\User;
use App\Support\SecurityLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A customer deletes their account. Their personal details are wiped from the account,
 * from their past bookings and from any stylist application. Bookings themselves stay
 * (amounts, dates and services are the stylist's and the platform's accounting
 * records) but no longer say who the client was. Reviews stay, signed "Former client".
 */
class AccountDeletion
{
    public const NAME = 'Former client';

    public function __construct(private UserSessions $sessions) {}

    /** Why the account can't be deleted yet, or null if it can. */
    public function blocker(User $user): ?string
    {
        if (! $user->isCustomer()) {
            return 'Stylist and admin accounts are closed by the Visions team. Please contact us.';
        }
        if ($user->bookings()->upcoming()->exists()) {
            return 'You have upcoming appointments. Cancel them first, then delete your account.';
        }

        return null;
    }

    public function delete(User $user): void
    {
        $disk = Storage::disk(config('visions.uploads.disk'));
        $placeholder = 'deleted-'.$user->id.'-'.Str::lower(Str::random(8)).'@deleted.invalid';

        DB::transaction(function () use ($user, $disk, $placeholder) {
            $user->bookings()->each(fn ($booking) => $booking->forceFill([
                'contact_name' => self::NAME,
                'contact_email' => $placeholder,
                'contact_phone' => '',
                'address_line' => null,
                'access_notes' => null,
            ])->save());

            foreach ($user->stylistApplications()->with('photos')->get() as $application) {
                foreach ($application->photos as $photo) {
                    $disk->delete($photo->path);
                }
                $application->photos()->delete();
                $application->delete();
            }

            $user->forceFill([
                'name' => self::NAME,
                'email' => $placeholder,
                'phone' => null,
                'saved_address' => null,
                'password' => Hash::make(Str::random(64)), // nobody can sign in to it again
                'remember_token' => null,
                'email_verified_at' => null,
            ])->save();
        });

        SecurityLog::record('account_deleted', 'success', ['user_id' => $user->id]);
        $this->sessions->endAll($user);
    }
}
