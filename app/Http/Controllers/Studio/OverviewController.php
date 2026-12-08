<?php

namespace App\Http\Controllers\Studio;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

/** Stylist dashboard home: KPIs, new requests and the next appointments. */
class OverviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);
        $mine = fn () => Booking::query()->where('stylist_id', $stylist->id)->forStudio();

        $requests = $mine()->requests()->with('addons')->orderBy('starts_at')->get();

        $upcoming = $mine()->where('status', BookingStatus::Confirmed->value)
            ->where('starts_at', '>=', Date::now())->orderBy('starts_at');

        $earnedThisMonth = $mine()->where('status', BookingStatus::Completed->value)
            ->whereBetween('starts_at', [Date::now()->startOfMonth(), Date::now()->endOfMonth()])
            ->sum('stylist_earnings');

        return view('studio.overview', [
            'stylist' => $stylist,
            'requests' => $requests,
            'upcoming' => (clone $upcoming)->limit(4)->get(),
            'upcomingCount' => $upcoming->count(),
            'toComplete' => $mine()->where('status', BookingStatus::Confirmed->value)->where('starts_at', '<', Date::now())->count(),
            'earnedThisMonth' => (int) $earnedThisMonth,
        ]);
    }
}
