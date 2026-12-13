<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Studio/BookingController.php
 * AI Contribution: 65% AI-Assisted | 35% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the stylist booking tabs and the accept, decline, complete and cancel
 *     actions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the stylist rules for handling requests, and the double-
 *     click and ownership cases found in testing. I also reviewed, tested and debugged this
 *     file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Studio;

use App\Booking\InvalidBookingAction;
use App\Booking\StylistBookingActions;
use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** The stylist's bookings: list by tab, detail, and the four status changes. */
class BookingController extends Controller
{
    /** Tab key => [label, filter]. */
    private function tabs(): array
    {
        $confirmed = BookingStatus::Confirmed->value;

        return [
            'requests' => ['New requests', fn (Builder $q) => $q->where('status', BookingStatus::Pending->value)->orderBy('starts_at')],
            'upcoming' => ['Upcoming', fn (Builder $q) => $q->where('status', $confirmed)->where('starts_at', '>=', Date::now())->orderBy('starts_at')],
            'past' => ['Past', fn (Builder $q) => $q->where(fn ($w) => $w
                ->where(fn ($c) => $c->where('status', $confirmed)->where('starts_at', '<', Date::now()))
                ->orWhere('status', BookingStatus::Completed->value))->orderByDesc('starts_at')],
            'closed' => ['Declined & cancelled', fn (Builder $q) => $q->whereIn('status', [BookingStatus::Declined->value, BookingStatus::Cancelled->value])->orderByDesc('starts_at')],
            'all' => ['All', fn (Builder $q) => $q->orderByDesc('starts_at')],
        ];
    }

    public function index(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);
        $mine = fn () => Booking::query()->where('stylist_id', $stylist->id)->forStudio();

        $tabs = $this->tabs();
        $counts = collect($tabs)->map(fn ($tab) => $tab[1]($mine())->reorder()->count());

        $tab = $request->query('tab');
        if (! isset($tabs[$tab])) {
            $tab = $counts['requests'] > 0 ? 'requests' : 'upcoming';
        }

        $bookings = $tabs[$tab][1]($mine())->with('addons')->paginate(20)->withQueryString();

        return view('studio.bookings.index', compact('tabs', 'counts', 'tab', 'bookings'));
    }

    public function show(Booking $booking): View
    {
        Gate::authorize('manage', $booking);
        $booking->load(['addons', 'payments' => fn ($q) => $q->where('status', 'success')]);

        return view('studio.bookings.show', compact('booking'));
    }

    public function accept(Booking $booking, StylistBookingActions $actions): RedirectResponse
    {
        return $this->act($booking, fn () => $actions->accept($booking), 'Booking accepted. '.$booking->contact_name.' is notified.');
    }

    public function decline(Request $request, Booking $booking, StylistBookingActions $actions): RedirectResponse
    {
        Gate::authorize('manage', $booking); // ownership before anything else
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:300']]);

        return $this->act($booking, fn () => $actions->decline($booking, $data['reason'] ?? null), 'Booking declined. The time is open again.');
    }

    public function complete(Booking $booking, StylistBookingActions $actions): RedirectResponse
    {
        return $this->act($booking, fn () => $actions->complete($booking), 'Marked as completed.');
    }

    public function cancel(Request $request, Booking $booking, StylistBookingActions $actions): RedirectResponse
    {
        Gate::authorize('manage', $booking); // ownership before anything else
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        return $this->act($booking, fn () => $actions->cancel($booking, $data['reason']), 'Appointment cancelled. '.$booking->contact_name.' is notified.');
    }

    private function act(Booking $booking, Closure $action, string $done): RedirectResponse
    {
        Gate::authorize('manage', $booking);

        try {
            $action();
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', $done);
    }
}
