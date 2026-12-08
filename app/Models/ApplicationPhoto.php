<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['path'])]
class ApplicationPhoto extends Model
{
    public function application(): BelongsTo
    {
        return $this->belongsTo(StylistApplication::class, 'application_id');
    }

    public function url(): string
    {
        return Storage::disk(config('visions.uploads.disk'))->url($this->path);
    }
}
