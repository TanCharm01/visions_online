<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Studio/EarningsController.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the stylist dashboard controller actions and queries.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove what a stylist needs to manage day to day, and the dashboard
 *     design from my prototype. I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Http\Controllers\Studio;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

/** What the stylist has earned (completed) and is lined up to earn (confirmed), after commission. */
class EarningsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);
        $mine = fn () => Booking::query()->where('stylist_id', $stylist->id)->forStudio();
        $completed = fn () => $mine()->where('status', BookingStatus::Completed->value);

        return view('studio.earnings', [
            'stylist' => $stylist,
            'earned' => (int) $completed()->sum('stylist_earnings'),
            'earnedThisMonth' => (int) $completed()->whereBetween('starts_at', [Date::now()->startOfMonth(), Date::now()->endOfMonth()])->sum('stylist_earnings'),
            'commission' => (int) $completed()->sum('commission_amount'),
            'lined_up' => (int) $mine()->where('status', BookingStatus::Confirmed->value)->sum('stylist_earnings'),
            'bookings' => $mine()->whereIn('status', [BookingStatus::Completed->value, BookingStatus::Confirmed->value])
                ->orderByDesc('starts_at')->paginate(20),
        ]);
    }
}
