<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Studio/OverviewController.php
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

/** Stylist dashboard home: KPIs, new requests and the next appointments. */
class OverviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);
        $mine = fn () => Booking::query()->where('stylist_id', $stylist->id)->forStudio();

        $requests = $mine()->requests()->with('addons')->orderBy('starts_at')->get();

        $upcoming = $mine()->where('status', BookingStatus::Confirmed->value)
            ->where('starts_at', '>=', Date::now())->orderBy('starts_at');

        $earnedThisMonth = $mine()->where('status', BookingStatus::Completed->value)
            ->whereBetween('starts_at', [Date::now()->startOfMonth(), Date::now()->endOfMonth()])
            ->sum('stylist_earnings');

        return view('studio.overview', [
            'stylist' => $stylist,
            'requests' => $requests,
            'upcoming' => (clone $upcoming)->limit(4)->get(),
            'upcomingCount' => $upcoming->count(),
            'toComplete' => $mine()->where('status', BookingStatus::Confirmed->value)->where('starts_at', '<', Date::now())->count(),
            'earnedThisMonth' => (int) $earnedThisMonth,
        ]);
    }
}
