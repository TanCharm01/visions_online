<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/BecomeStylistController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the application form controller: show() and store() with photo
 *     uploads.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the stylist onboarding process the client wants, the
 *     required fields and the upload limits. I also reviewed, tested and debugged this file by
 *     hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers;

use App\Stylists\StylistApplications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Become a stylist" (prototype "Become a provider"): anyone can read it; customers apply. */
class BecomeStylistController extends Controller
{
    public const MAX_PHOTOS = 6;

    public function show(Request $request): View
    {
        $user = $request->user();

        if (! $user) {
            // After logging in or signing up, come back here to apply.
            $request->session()->put('url.intended', route('become'));
        }

        return view('pages.become', [
            'user' => $user,
            'latest' => $user?->stylistApplications()->first(),
            'maxPhotos' => self::MAX_PHOTOS,
        ]);
    }

    public function store(Request $request, StylistApplications $applications): RedirectResponse
    {
        $user = $request->user();

        if ($user->stylistApplications()->pending()->exists()) {
            return redirect()->route('become')->with('status', 'Your application is already with the Visions team.');
        }

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:80'],
            'owner_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^[0-9+()\-.\s]{7,}$/'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => [Rule::in(config('visions.catalogue.categories'))],
            'offers_studio' => ['boolean'],
            'offers_house_call' => ['boolean'],
            'area' => ['required', Rule::in(config('visions.catalogue.areas'))],
            'bio' => ['required', 'string', 'min:20', 'max:1500'],
            'photos' => ['nullable', 'array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => ['image', 'mimes:'.implode(',', config('visions.uploads.mimes')), 'max:'.config('visions.uploads.max_kb'), 'dimensions:max_width=6000,max_height=6000'],
        ], [
            'categories.required' => 'Pick at least one service you offer.',
            'phone.regex' => 'Enter a phone number, e.g. (301) 555-0123.',
            'bio.min' => 'Tell us a little more about your experience (20 characters or more).',
            'photos.max' => 'Upload at most '.self::MAX_PHOTOS.' photos.',
            'photos.*.image' => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.mimes' => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
            'photos.*.dimensions' => 'Each photo must be 6000 × 6000 pixels or smaller.',
        ]);

        if (! $request->boolean('offers_studio') && ! $request->boolean('offers_house_call')) {
            return back()->withInput()->withErrors(['offers_studio' => 'Choose at least one: at your studio or house calls.']);
        }

        $applications->submit($user, [
            'business_name' => trim($data['business_name']),
            'owner_name' => trim($data['owner_name']),
            'email' => strtolower(trim($data['email'])),
            'phone' => trim($data['phone']),
            'categories' => array_values(array_unique($data['categories'])),
            'offers_studio' => $request->boolean('offers_studio'),
            'offers_house_call' => $request->boolean('offers_house_call'),
            'area' => $data['area'],
            'bio' => trim($data['bio']),
        ], $request->file('photos', []));

        return redirect()->route('become')->with('applied', true);
    }
}
