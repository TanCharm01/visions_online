<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/StylistController.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the controller that loads stylists for the page.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove what the home page and directory must show, taken from my
 *     prototype. I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Http\Controllers;

use App\Models\Stylist;
use App\Services\StylistDirectory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StylistController extends Controller
{
    public const TABS = ['services' => 'Services', 'portfolio' => 'Portfolio', 'availability' => 'Availability', 'reviews' => 'Reviews', 'about' => 'About'];

    public function index(): View
    {
        return view('stylists.index');
    }

    public function show(Request $request, Stylist $stylist, StylistDirectory $directory): View
    {
        // Hidden pages stay visible to their owner and to admins, so they can check them.
        $viewer = $request->user();
        $canPreview = $viewer && ($viewer->isAdmin() || $viewer->id === $stylist->user_id);
        abort_unless($stylist->is_active || $canPreview, 404);

        $stylist->load([
            'user',
            'activeServices',
            'portfolioPhotos',
            'weeklyHours',
            'blockedDates',
            'reviews' => fn ($q) => $q->with('customer')->limit(20),
        ]);

        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'services';

        return view('stylists.show', [
            'stylist' => $stylist,
            'tabs' => self::TABS,
            'tab' => $tab,
            'next' => $directory->nextAvailable($stylist),
            'isPreview' => ! $stylist->is_active,
        ]);
    }
}
