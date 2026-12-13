<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Admin/BookingController.php
 * AI Contribution: 65% AI-Assisted | 35% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the admin bookings list (filters, pagination) and the update action.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove which booking changes an admin may make, plus the audit and
 *     tampered-filter cases found in testing. I also reviewed, tested and debugged this file
 *     by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Admin;

use App\Booking\AdminBookingActions;
use App\Booking\InvalidBookingAction;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin "All bookings": every booking on the marketplace, with booking and payment status controls. */
class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = [
            'all' => ['All', fn (Builder $q) => $q],
            'requests' => ['New requests', fn (Builder $q) => $q->requests()],
            'upcoming' => ['Upcoming', fn (Builder $q) => $q->where('status', BookingStatus::Confirmed->value)->where('starts_at', '>=', Date::now())],
            'completed' => ['Completed', fn (Builder $q) => $q->where('status', BookingStatus::Completed->value)],
            'closed' => ['Cancelled & declined', fn (Builder $q) => $q->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::Declined->value])],
            'unpaid' => ['Awaiting payment', fn (Builder $q) => $q->where('status', BookingStatus::Pending->value)->where('payment_status', PaymentStatus::Unpaid->value)],
        ];
        $tab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'all';
        $search = mb_substr(trim((string) $request->query('q')), 0, 80);

        $query = fn () => Booking::query()->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->where('reference', 'like', "%{$search}%")
            ->orWhere('contact_name', 'like', "%{$search}%")
            ->orWhere('contact_email', 'like', "%{$search}%")
            ->orWhereHas('stylist', fn ($s) => $s->where('business_name', 'like', "%{$search}%"))));

        return view('admin.bookings.index', [
            'tabs' => $tabs,
            'tab' => $tab,
            'search' => $search,
            'counts' => collect($tabs)->map(fn ($t) => $t[1]($query())->count()),
            'bookings' => $tabs[$tab][1]($query())->with('stylist')->latest()->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function update(Request $request, Booking $booking, AdminBookingActions $actions): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'payment_status' => ['required', Rule::enum(PaymentStatus::class)],
        ]);

        try {
            $actions->update($booking, BookingStatus::from($data['status']), PaymentStatus::from($data['payment_status']));
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', "{$booking->reference} updated.");
    }
}
