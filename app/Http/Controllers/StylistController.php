<?php

namespace App\Http\Controllers;

use App\Models\Stylist;
use App\Models\WeeklyHour;
use App\Services\StylistDirectory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StylistController extends Controller
{
    public const TABS = ['services' => 'Services', 'portfolio' => 'Portfolio', 'availability' => 'Availability', 'reviews' => 'Reviews', 'about' => 'About'];

    public function index(): View
    {
        return view('stylists.index');
    }

    public function show(Request $request, Stylist $stylist, StylistDirectory $directory): View
    {
        // Hidden pages stay visible to their owner and to admins, so they can check them.
        $viewer = $request->user();
        $canPreview = $viewer && ($viewer->isAdmin() || $viewer->id === $stylist->user_id);
        abort_unless($stylist->is_active || $canPreview, 404);

        $stylist->load([
            'user',
            'activeServices',
            'portfolioPhotos',
            'weeklyHours',
            'blockedDates',
            'reviews' => fn ($q) => $q->with('customer')->limit(20),
        ]);

        $hours = $stylist->weeklyHours->keyBy('weekday');
        // Monday first, as people read a working week.
        $week = collect([1, 2, 3, 4, 5, 6, 0])->map(fn (int $day) => [
            'day' => WeeklyHour::DAY_NAMES[$day],
            'hours' => $hours->get($day),
        ]);

        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'services';

        return view('stylists.show', [
            'stylist' => $stylist,
            'tabs' => self::TABS,
            'tab' => $tab,
            'week' => $week,
            'next' => $directory->nextAvailable($stylist),
            'isPreview' => ! $stylist->is_active,
        ]);
    }
}
