<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Customer/ReviewController.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the review store() action.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the rule that only a customer with a completed booking can
 *     review, once per booking. I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** A client reviews a completed booking, once. The stylist's rating is refreshed by the Review model. */
class ReviewController extends Controller
{
    public function store(Request $request, Booking $booking): RedirectResponse
    {
        Gate::authorize('review', $booking);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'body' => ['required', 'string', 'min:10', 'max:1000'],
        ], [
            'rating.required' => 'Choose a star rating.',
            'body.required' => 'Tell other clients a little about your visit.',
            'body.min' => 'Write at least a short sentence (10 characters or more).',
        ]);

        $review = new Review(['rating' => $data['rating'], 'body' => trim($data['body']), 'service_name' => $booking->service_name]);
        $review->forceFill(['booking_id' => $booking->id, 'customer_id' => $booking->customer_id, 'stylist_id' => $booking->stylist_id]);

        try {
            $review->save();
        } catch (UniqueConstraintViolationException) {
            // A second submit raced the first: the review already exists.
        }

        return redirect()->route('bookings.show', $booking)->with('status', 'Thank you! Your review is on '.$booking->stylist->business_name."'s page.");
    }
}
