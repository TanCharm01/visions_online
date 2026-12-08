<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Stylist;
use App\Payments\PayoutService;
use Illuminate\Support\Facades\Date;
use Illuminate\View\View;

/** Admin home (prototype "Marketplace overview"): KPIs, a week of sales, top stylists, recent bookings. */
class OverviewController extends Controller
{
    public function __invoke(PayoutService $payouts): View
    {
        $month = [Date::now()->startOfMonth(), Date::now()->endOfMonth()];
        $thisMonth = Booking::query()->sold()->whereBetween('created_at', $month)->get();

        // Bookings value per day for the last 7 days (by the day the booking was made).
        $from = Date::today()->subDays(6);
        $byDay = Booking::query()->sold()->where('created_at', '>=', $from)->get()
            ->groupBy(fn (Booking $b) => $b->created_at->format('Y-m-d'))
            ->map->sum('total');
        $days = collect(range(0, 6))->map(fn ($i) => $from->copy()->addDays($i))
            ->map(fn ($d) => ['label' => $d->format('D'), 'date' => $d->format('j M'), 'value' => (int) ($byDay[$d->format('Y-m-d')] ?? 0)]);
        $max = max(1, $days->max('value'));

        $top = Stylist::query()
            ->withSum(['bookings as sold_total' => fn ($q) => $q->sold()], 'total')
            ->withCount(['bookings as sold_count' => fn ($q) => $q->sold()])
            ->orderByDesc('sold_total')->limit(4)->get()
            ->filter(fn (Stylist $s) => $s->sold_count > 0);

        return view('admin.overview', [
            'value' => (int) $thisMonth->sum('total'),
            'revenue' => (int) $thisMonth->sum(fn (Booking $b) => $b->platformCut()),
            'count' => $thisMonth->count(),
            'payoutsDue' => (int) $payouts->due()->sum('due'),
            'activeStylists' => Stylist::query()->listed()->count(),
            'days' => $days->map(fn ($d) => $d + ['height' => max(2, (int) round($d['value'] / $max * 100))]),
            'top' => $top,
            'recent' => Booking::query()->with('stylist')->latest()->latest('id')->limit(6)->get(),
        ]);
    }
}
