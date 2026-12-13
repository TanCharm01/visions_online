<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Stylists/StylistApplications.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated submit(), approve() and reject() for stylist applications.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the approval workflow and what is created when the platform
 *     owner approves a stylist. I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Stylists;

use App\Booking\InvalidBookingAction;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\Stylist;
use App\Models\StylistApplication;
use App\Models\User;
use App\Notifications\ApplicationDecided;
use App\Support\Art;
use App\Support\PhotoUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The "Become a stylist" flow:
 *
 *   customer applies --> pending --approve--> approved: stylist page created (live once she
 *                                                       adds a service), account becomes a stylist
 *                                 --reject---> rejected: she may apply again
 */
class StylistApplications
{
    public function __construct(private PhotoUploads $uploads) {}

    /** @param  list<UploadedFile>  $photos */
    public function submit(User $user, array $details, array $photos): StylistApplication
    {
        $disk = config('visions.uploads.disk');

        return DB::transaction(function () use ($user, $details, $photos, $disk) {
            $application = $user->stylistApplications()->create($details);
            $application->forceFill(['status' => ApplicationStatus::Pending])->save();

            foreach ($photos as $file) {
                $application->photos()->create(['path' => $this->uploads->store($file, 'applications/'.$application->id, $disk)]);
            }

            return $application;
        });
    }

    public function approve(StylistApplication $application, User $admin): Stylist
    {
        $stylist = DB::transaction(function () use ($application, $admin) {
            $app = StylistApplication::whereKey($application->getKey())->lockForUpdate()->firstOrFail();
            if (! $app->isPending()) {
                throw new InvalidBookingAction('This application was already '.strtolower($app->status->label()).'.');
            }

            $user = $app->user;
            if ($user->stylist || ! $user->isCustomer()) {
                throw new InvalidBookingAction("{$user->email} already has a stylist page or is not a customer account.");
            }

            $category = $app->categories[0] ?? 'Braids';
            $stylist = new Stylist([
                'business_name' => $app->business_name,
                'area' => $app->area,
                'bio' => $app->bio,
                'offers_studio' => $app->offers_studio,
                'offers_house_call' => $app->offers_house_call,
                'travel_fee' => 0,
                'coverage_areas' => $app->offers_house_call ? $app->area : null,
            ]);
            $stylist->forceFill([
                'user_id' => $user->id,
                'slug' => $this->uniqueSlug($app->business_name),
                'commission_rate' => config('visions.commission.default_percent'),
                'is_active' => true,
                'approved_at' => Date::now(),
                'avatar_colour' => Art::AVATAR_COLOURS[$user->id % count(Art::AVATAR_COLOURS)],
                'cover_art' => Art::forCategory($category),
            ])->save();

            // Her application photos become her first portfolio photos.
            $disk = Storage::disk(config('visions.uploads.disk'));
            foreach ($app->photos as $i => $photo) {
                $to = 'portfolio/'.$stylist->id.'/'.basename($photo->path);
                if ($disk->exists($photo->path)) {
                    $disk->copy($photo->path, $to);
                    $stylist->portfolioPhotos()->create(['path' => $to, 'sort' => $i + 1]);
                }
            }

            $user->forceFill(['role' => Role::Stylist, 'phone' => $user->phone ?: $app->phone])->save();

            $app->forceFill([
                'status' => ApplicationStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => Date::now(),
                'stylist_id' => $stylist->id,
            ])->save();

            return $stylist;
        });

        $this->notify($application->fresh());

        return $stylist;
    }

    public function reject(StylistApplication $application, User $admin, ?string $note = null): void
    {
        DB::transaction(function () use ($application, $admin, $note) {
            $app = StylistApplication::whereKey($application->getKey())->lockForUpdate()->firstOrFail();
            if (! $app->isPending()) {
                throw new InvalidBookingAction('This application was already '.strtolower($app->status->label()).'.');
            }

            $app->forceFill([
                'status' => ApplicationStatus::Rejected,
                'decision_note' => filled($note) ? trim($note) : null,
                'reviewed_by' => $admin->id,
                'reviewed_at' => Date::now(),
            ])->save();
        });

        $this->notify($application->fresh());
    }

    private function notify(StylistApplication $application): void
    {
        Notification::route('mail', $application->email)->notify(new ApplicationDecided($application));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'stylist';
        $slug = $base;
        for ($i = 2; Stylist::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
