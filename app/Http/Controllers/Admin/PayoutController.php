<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Admin/PayoutController.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the admin controller actions, queries and redirects with flash
 *     messages.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove what the platform owner needs to see and approve, the admin
 *     screen layouts, and the payout and approval rules. I also reviewed, tested and debugged
 *     this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Http\Controllers\Admin;

use App\Booking\InvalidBookingAction;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\Stylist;
use App\Payments\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin "Payouts": what each stylist is owed for completed bookings, and a record of paying it. */
class PayoutController extends Controller
{
    public function index(PayoutService $payouts): View
    {
        return view('admin.payouts', [
            'due' => $payouts->due(),
            'history' => Payout::query()->with(['stylist', 'paidBy'])->latest('paid_at')->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request, Stylist $stylist, PayoutService $payouts): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $payout = $payouts->pay($stylist, $request->user(), $data['note'] ?? null);
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', 'Recorded a payout of '.money($payout->amount)." to {$stylist->business_name}.");
    }
}
