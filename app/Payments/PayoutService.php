<?php

namespace App\Payments;

use App\Booking\InvalidBookingAction;
use App\Models\Booking;
use App\Models\Payout;
use App\Models\Stylist;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

/**
 * Works out what Visions owes each stylist and records paying it.
 *
 * For each completed, paid booking not yet paid out:
 *   gross      = what the client paid in total (online + on the day)
 *   commission = platform commission + booking fee (what Visions keeps)
 *   collected  = the balance the stylist took in person on the day
 *   due        = paid online − commission (Visions holds the online payment)
 * so gross − commission = collected + due, the stylist's full earnings.
 */
class PayoutService
{
    /** One summary row per stylist who has something due, biggest first. */
    public function due(): Collection
    {
        return Booking::query()->payable()->with('stylist')->get()
            ->groupBy('stylist_id')
            ->map(fn (Collection $bookings) => $this->summarise($bookings) + ['stylist' => $bookings->first()->stylist])
            ->sortByDesc('due')
            ->values();
    }

    /** Record that the stylist was paid for everything currently due. */
    public function pay(Stylist $stylist, User $admin, ?string $note = null): Payout
    {
        return DB::transaction(function () use ($stylist, $admin, $note) {
            $bookings = Booking::query()->payable()->where('stylist_id', $stylist->id)->lockForUpdate()->get();

            if ($bookings->isEmpty()) {
                throw new InvalidBookingAction('There is nothing to pay '.$stylist->business_name.' right now.');
            }

            $sum = $this->summarise($bookings);

            $payout = new Payout;
            $payout->forceFill([
                'stylist_id' => $stylist->id,
                'booking_count' => $sum['count'],
                'gross' => $sum['gross'],
                'commission' => $sum['commission'],
                'collected' => $sum['collected'],
                'amount' => $sum['due'],
                'paid_at' => Date::now(),
                'paid_by' => $admin->id,
                'note' => filled($note) ? trim($note) : null,
            ])->save();

            Booking::whereKey($bookings->modelKeys())->update(['payout_id' => $payout->id]);

            return $payout;
        });
    }

    /** @return array{count:int, gross:int, commission:int, collected:int, due:int} */
    private function summarise(Collection $bookings): array
    {
        return [
            'count' => $bookings->count(),
            'gross' => (int) $bookings->sum('total'),
            'commission' => (int) $bookings->sum(fn (Booking $b) => $b->platformCut()),
            'collected' => (int) $bookings->sum(fn (Booking $b) => max(0, $b->total - $b->amount_paid)),
            'due' => (int) $bookings->sum(fn (Booking $b) => $b->payoutDue()),
        ];
    }
}
