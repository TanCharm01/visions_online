<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Models/Service.php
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

use App\Support\Duration;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'category', 'description', 'price', 'duration_min', 'art_key', 'is_active', 'sort'])]
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'duration_min' => 'integer',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    public function addons(): HasMany
    {
        return $this->hasMany(ServiceAddon::class)->orderBy('id');
    }

    /** "≈ 6 hrs" style duration, as in the prototype. */
    public function durationLabel(): string
    {
        return Duration::format($this->duration_min);
    }
}
