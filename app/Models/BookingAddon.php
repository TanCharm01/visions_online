<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An add-on as it was priced when the booking was made. */
#[Fillable(['name', 'price'])]
class BookingAddon extends Model
{
    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
