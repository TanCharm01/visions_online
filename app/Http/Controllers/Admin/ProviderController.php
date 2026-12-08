<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Stylist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin "Providers": every stylist, with their commission rate and whether customers can book them. */
class ProviderController extends Controller
{
    /** Highest commission the admin can set, in percent. */
    private const MAX_COMMISSION = 50;

    public function index(): View
    {
        return view('admin.providers', [
            'stylists' => Stylist::query()->with('user')
                ->withCount(['services', 'bookings as paid_bookings_count' => fn ($q) => $q->forStudio()])
                ->orderBy('business_name')->get(),
            'max' => self::MAX_COMMISSION,
        ]);
    }

    public function update(Request $request, Stylist $stylist): RedirectResponse
    {
        $max = self::MAX_COMMISSION;
        $data = $request->validateWithBag('provider_'.$stylist->id, [
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:'.$max, 'multiple_of:0.5'],
        ], [
            'commission_rate.max' => 'Commission can be at most :max%.',
            'commission_rate.multiple_of' => 'Use whole or half percentages, like 15 or 12.5.',
        ]);

        $stylist->forceFill(['commission_rate' => $data['commission_rate']])->save();

        return back()->with('status', "{$stylist->business_name}'s commission is now ".rtrim(rtrim($stylist->commission_rate, '0'), '.').'%. It applies to new bookings.');
    }

    public function toggle(Stylist $stylist): RedirectResponse
    {
        $stylist->forceFill(['is_active' => ! $stylist->is_active])->save();

        return back()->with('status', $stylist->is_active
            ? "{$stylist->business_name} is active and can be booked again."
            : "{$stylist->business_name} is hidden from the marketplace. Existing bookings are not affected.");
    }
}
