<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Admin/ProviderController.php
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

use App\Http\Controllers\Controller;
use App\Models\Stylist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin "Providers": every stylist, with their commission rate and whether customers can book them. */
class ProviderController extends Controller
{
    /** Highest commission the admin can set, in percent. */
    private const MAX_COMMISSION = 50;

    public function index(): View
    {
        return view('admin.providers', [
            'stylists' => Stylist::query()->with('user')
                ->withCount(['services', 'bookings as paid_bookings_count' => fn ($q) => $q->forStudio()])
                ->orderBy('business_name')->get(),
            'max' => self::MAX_COMMISSION,
        ]);
    }

    public function update(Request $request, Stylist $stylist): RedirectResponse
    {
        $max = self::MAX_COMMISSION;
        $data = $request->validateWithBag('provider_'.$stylist->id, [
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:'.$max, 'multiple_of:0.5'],
        ], [
            'commission_rate.max' => 'Commission can be at most :max%.',
            'commission_rate.multiple_of' => 'Use whole or half percentages, like 15 or 12.5.',
        ]);

        $stylist->forceFill(['commission_rate' => $data['commission_rate']])->save();

        return back()->with('status', "{$stylist->business_name}'s commission is now ".rtrim(rtrim($stylist->commission_rate, '0'), '.').'%. It applies to new bookings.');
    }

    public function toggle(Stylist $stylist): RedirectResponse
    {
        $stylist->forceFill(['is_active' => ! $stylist->is_active])->save();

        return back()->with('status', $stylist->is_active
            ? "{$stylist->business_name} is active and can be booked again."
            : "{$stylist->business_name} is hidden from the marketplace. Existing bookings are not affected.");
    }
}
