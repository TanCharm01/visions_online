<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Models/PortfolioPhoto.php
 * AI Contribution: 75% AI-Assisted | 25% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Eloquent model, casts, relationships and helper accessors.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the data model and the fields the business needs (designed
 *     in PLAN.md). I also reviewed, tested and debugged this file by hand before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** An uploaded photo (path) or, for seeded demo stylists, an illustrated placeholder (art_key). */
#[Fillable(['path', 'art_key', 'sort'])]
class PortfolioPhoto extends Model
{
    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    public function url(): ?string
    {
        return $this->path ? Storage::disk(config('visions.uploads.disk'))->url($this->path) : null;
    }
}
