<?php

namespace App\Http\Controllers\Admin;

use App\Booking\InvalidBookingAction;
use App\Http\Controllers\Controller;
use App\Models\Payout;
use App\Models\Stylist;
use App\Payments\PayoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin "Payouts": what each stylist is owed for completed bookings, and a record of paying it. */
class PayoutController extends Controller
{
    public function index(PayoutService $payouts): View
    {
        return view('admin.payouts', [
            'due' => $payouts->due(),
            'history' => Payout::query()->with(['stylist', 'paidBy'])->latest('paid_at')->latest('id')->limit(20)->get(),
        ]);
    }

    public function store(Request $request, Stylist $stylist, PayoutService $payouts): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $payout = $payouts->pay($stylist, $request->user(), $data['note'] ?? null);
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', 'Recorded a payout of '.money($payout->amount)." to {$stylist->business_name}.");
    }
}
