<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/HomeController.php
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

use App\Models\Review;
use App\Services\StylistDirectory;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(StylistDirectory $directory): View
    {
        $stylists = $directory->all();

        $categories = collect(config('visions.catalogue.categories'))->map(fn (string $category) => [
            'name' => $category,
            'count' => $stylists->filter(fn ($s) => $s->activeServices->contains('category', $category))->count(),
        ]);

        // Real five-star reviews of listed stylists stand in for the prototype's sample testimonials.
        $testimonials = Review::with(['customer', 'stylist'])
            ->where('rating', 5)
            ->whereHas('stylist', fn ($q) => $q->listed())
            ->latest()
            ->latest('id')
            ->take(3)
            ->get();

        return view('pages.home', [
            'directory' => $directory,
            'stylists' => $stylists,
            'hero' => $stylists->first(),
            'top' => $directory->sort($stylists, 'rate')->take(4),
            'categories' => $categories,
            'testimonials' => $testimonials,
        ]);
    }
}
