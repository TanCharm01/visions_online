<?php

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
