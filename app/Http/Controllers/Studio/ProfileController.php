<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Studio/ProfileController.php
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

use App\Http\Controllers\Controller;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Stylist "My profile page": the details clients see. The page address (slug) never changes. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('studio.profile', ['stylist' => $request->user()->stylist ?? abort(404)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $stylist = $request->user()->stylist ?? abort(404);

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:80'],
            'area' => ['required', Rule::in(config('visions.catalogue.areas'))],
            'tagline' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1500'],
            'offers_studio' => ['boolean'],
            'offers_house_call' => ['boolean'],
            'travel_fee' => ['nullable', 'required_if_accepted:offers_house_call', 'numeric', 'min:0', 'max:500', 'decimal:0,2'],
            'coverage_areas' => ['nullable', 'required_if_accepted:offers_house_call', 'string', 'max:255'],
        ], [
            'travel_fee.required_if_accepted' => 'Set a travel fee for house calls (0 if free).',
            'coverage_areas.required_if_accepted' => 'List the areas you travel to.',
        ]);

        if (! $request->boolean('offers_studio') && ! $request->boolean('offers_house_call')) {
            return back()->withInput()->withErrors(['offers_studio' => 'Choose at least one: at your studio or house calls.']);
        }

        $stylist->fill([
            'business_name' => trim($data['business_name']),
            'area' => $data['area'],
            'tagline' => filled($data['tagline'] ?? null) ? trim($data['tagline']) : null,
            'bio' => filled($data['bio'] ?? null) ? trim($data['bio']) : null,
            'offers_studio' => $request->boolean('offers_studio'),
            'offers_house_call' => $request->boolean('offers_house_call'),
            'travel_fee' => $request->boolean('offers_house_call') ? Money::toMinor($data['travel_fee'] ?? 0) : $stylist->travel_fee,
            'coverage_areas' => filled($data['coverage_areas'] ?? null)
                ? collect(explode(',', $data['coverage_areas']))->map(fn ($a) => trim($a))->filter()->implode(', ')
                : $stylist->coverage_areas,
        ])->save();

        return back()->with('status', 'Your profile was saved.');
    }
}
