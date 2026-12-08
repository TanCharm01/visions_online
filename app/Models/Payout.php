<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Money Visions sent a stylist for a batch of completed bookings. Created only by PayoutService. */
class Payout extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'booking_count' => 'integer',
            'gross' => 'integer',
            'commission' => 'integer',
            'collected' => 'integer',
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function stylist(): BelongsTo
    {
        return $this->belongsTo(Stylist::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
