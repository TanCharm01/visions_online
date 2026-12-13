<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Studio/PortfolioController.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated portfolio photo upload and delete actions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the upload limits and the policy that only the owner may
 *     delete a photo. I also reviewed, tested and debugged this file by hand before each
 *     commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Models\PortfolioPhoto;
use App\Support\PhotoUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Stylist "Portfolio": upload photos of her work and remove them. They show on her public page. */
class PortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);

        return view('studio.portfolio', [
            'stylist' => $stylist,
            'photos' => $stylist->portfolioPhotos,
            'max' => (int) config('visions.uploads.max_portfolio'),
        ]);
    }

    public function store(Request $request, PhotoUploads $uploads): RedirectResponse
    {
        $stylist = $request->user()->stylist ?? abort(404);
        $max = (int) config('visions.uploads.max_portfolio');
        $room = $max - $stylist->portfolioPhotos()->whereNotNull('path')->count();

        $request->validate([
            'photos' => ['required', 'array', 'min:1', 'max:'.max(1, min(10, $room))],
            'photos.*' => ['image', 'mimes:'.implode(',', config('visions.uploads.mimes')), 'max:'.config('visions.uploads.max_kb'), 'dimensions:min_width=300,min_height=300,max_width=6000,max_height=6000'],
        ], [
            'photos.required' => 'Choose at least one photo.',
            'photos.max' => $room > 0 ? "You can add {$room} more ".str('photo')->plural($room).' (up to 10 at a time).' : "Your portfolio is full ({$max} photos). Remove one to add another.",
            'photos.*.image' => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.mimes' => 'Each file must be a photo (JPG, PNG or WebP).',
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
            'photos.*.dimensions' => 'Each photo must be between 300 × 300 and 6000 × 6000 pixels.',
        ]);

        if ($room < 1) {
            return back()->withErrors(['photos' => "Your portfolio is full ({$max} photos). Remove one to add another."]);
        }

        $disk = config('visions.uploads.disk');
        $sort = (int) $stylist->portfolioPhotos()->max('sort');

        DB::transaction(function () use ($request, $stylist, $disk, $uploads, &$sort) {
            // Her own work replaces the sample placeholders.
            $stylist->portfolioPhotos()->whereNull('path')->delete();

            foreach ($request->file('photos') as $file) {
                $path = $uploads->store($file, 'portfolio/'.$stylist->id, $disk);
                $stylist->portfolioPhotos()->create(['path' => $path, 'sort' => ++$sort]);
            }
        });

        $n = count($request->file('photos'));

        return back()->with('status', $n.' '.str('photo')->plural($n).' added to your portfolio.');
    }

    public function destroy(PortfolioPhoto $photo): RedirectResponse
    {
        Gate::authorize('delete', $photo);

        $photo->delete();
        if ($photo->path) {
            Storage::disk(config('visions.uploads.disk'))->delete($photo->path);
        }

        return back()->with('status', 'Photo removed.');
    }
}
