<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A day the stylist is not taking bookings. */
#[Fillable(['date'])]
class BlockedDate extends Model
{
    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }
}
