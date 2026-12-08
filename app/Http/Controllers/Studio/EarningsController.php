<?php

namespace App\Http\Controllers\Studio;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

/** What the stylist has earned (completed) and is lined up to earn (confirmed), after commission. */
class EarningsController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);
        $mine = fn () => Booking::query()->where('stylist_id', $stylist->id)->forStudio();
        $completed = fn () => $mine()->where('status', BookingStatus::Completed->value);

        return view('studio.earnings', [
            'stylist' => $stylist,
            'earned' => (int) $completed()->sum('stylist_earnings'),
            'earnedThisMonth' => (int) $completed()->whereBetween('starts_at', [Date::now()->startOfMonth(), Date::now()->endOfMonth()])->sum('stylist_earnings'),
            'commission' => (int) $completed()->sum('commission_amount'),
            'lined_up' => (int) $mine()->where('status', BookingStatus::Confirmed->value)->sum('stylist_earnings'),
            'bookings' => $mine()->whereIn('status', [BookingStatus::Completed->value, BookingStatus::Confirmed->value])
                ->orderByDesc('starts_at')->paginate(20),
        ]);
    }
}
