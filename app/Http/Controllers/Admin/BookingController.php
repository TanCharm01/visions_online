<?php

namespace App\Http\Controllers\Admin;

use App\Booking\AdminBookingActions;
use App\Booking\InvalidBookingAction;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin "All bookings": every booking on the marketplace, with booking and payment status controls. */
class BookingController extends Controller
{
    public function index(Request $request): View
    {
        $tabs = [
            'all' => ['All', fn (Builder $q) => $q],
            'requests' => ['New requests', fn (Builder $q) => $q->requests()],
            'upcoming' => ['Upcoming', fn (Builder $q) => $q->where('status', BookingStatus::Confirmed->value)->where('starts_at', '>=', Date::now())],
            'completed' => ['Completed', fn (Builder $q) => $q->where('status', BookingStatus::Completed->value)],
            'closed' => ['Cancelled & declined', fn (Builder $q) => $q->whereIn('status', [BookingStatus::Cancelled->value, BookingStatus::Declined->value])],
            'unpaid' => ['Awaiting payment', fn (Builder $q) => $q->where('status', BookingStatus::Pending->value)->where('payment_status', PaymentStatus::Unpaid->value)],
        ];
        $tab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'all';
        $search = mb_substr(trim((string) $request->query('q')), 0, 80);

        $query = fn () => Booking::query()->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
            ->where('reference', 'like', "%{$search}%")
            ->orWhere('contact_name', 'like', "%{$search}%")
            ->orWhere('contact_email', 'like', "%{$search}%")
            ->orWhereHas('stylist', fn ($s) => $s->where('business_name', 'like', "%{$search}%"))));

        return view('admin.bookings.index', [
            'tabs' => $tabs,
            'tab' => $tab,
            'search' => $search,
            'counts' => collect($tabs)->map(fn ($t) => $t[1]($query())->count()),
            'bookings' => $tabs[$tab][1]($query())->with('stylist')->latest()->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function update(Request $request, Booking $booking, AdminBookingActions $actions): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(BookingStatus::class)],
            'payment_status' => ['required', Rule::enum(PaymentStatus::class)],
        ]);

        try {
            $actions->update($booking, BookingStatus::from($data['status']), PaymentStatus::from($data['payment_status']));
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', "{$booking->reference} updated.");
    }
}
