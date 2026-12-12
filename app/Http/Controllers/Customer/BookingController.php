<?php

namespace App\Http\Controllers\Customer;

use App\Booking\BookingService;
use App\Booking\PriceCalculator;
use App\Booking\Quote;
use App\Booking\SlotUnavailable;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Notifications\ClientCancelled;
use Illuminate\Support\Facades\Notification;
use App\Http\Requests\Customer\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Stylist;
use App\Services\SlotGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use InvalidArgumentException;

class BookingController extends Controller
{
    /** Checkout step 1: your details (and the house-call address). */
    public function create(Request $request, Stylist $stylist, SlotGenerator $slots, PriceCalculator $prices): View|RedirectResponse
    {
        abort_unless($stylist->is_active, 404);

        try {
            $quote = Quote::fromInput($stylist, $request->query());
        } catch (InvalidArgumentException $e) {
            return $this->backToProfile($stylist, $e->getMessage());
        }

        if (! $quote->startsAt || ! $this->stillOpen($stylist, $quote, $slots)) {
            return $this->backToProfile($stylist, 'That time is no longer available. Please pick another.');
        }

        $user = $request->user();

        return view('bookings.create', [
            'stylist' => $stylist,
            'quote' => $quote,
            'price' => $prices->price($quote),
            'areas' => $stylist->coverageList()->whenEmpty(fn ($c) => $c->push($stylist->area)),
            'defaults' => [
                'contact_name' => $user->name,
                'contact_email' => $user->email,
                'contact_phone' => $user->phone,
                'address_line' => $user->saved_address,
            ],
        ]);
    }

    public function store(StoreBookingRequest $request, Stylist $stylist, BookingService $bookings): RedirectResponse
    {
        abort_unless($stylist->is_active, 404);

        try {
            $quote = Quote::fromInput($stylist, $request->only(['service', 'length', 'addons', 'mode', 'date', 'time']));
            $booking = $bookings->create($request->user(), $quote, $request->validated());
        } catch (SlotUnavailable $e) {
            // A double click: the first click already holds this exact time for this customer.
            $own = isset($quote) ? $request->user()->bookings()->holdingTime()
                ->where('stylist_id', $stylist->id)->where('starts_at', $quote->startsAt)->latest('id')->first() : null;
            if ($own?->isAwaitingPayment()) {
                return redirect()->route('payments.create', $own);
            }

            return $this->backToProfile($stylist, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            return $this->backToProfile($stylist, $e->getMessage());
        }

        return redirect()->route('payments.create', $booking);
    }

    /** The booking ticket (prototype confirmation page). */
    public function show(Booking $booking): View
    {
        Gate::authorize('view', $booking);
        $booking->load(['stylist', 'addons', 'payments']);

        return view('bookings.show', ['booking' => $booking]);
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $wasPaid = $booking->payment_status !== PaymentStatus::Unpaid; // the stylist only ever saw paid bookings
        $bookings->cancel($booking, 'Cancelled by the customer.');
        $booking->refresh();

        Notification::route('mail', $booking->contact_email)->notify(new ClientCancelled($booking, toStylist: false));
        if ($wasPaid) {
            $booking->stylist->user?->notify(new ClientCancelled($booking, toStylist: true));
        }

        return redirect()->route('account', ['tab' => 'upcoming'])
            ->with('status', 'Appointment '.$booking->reference.' cancelled. The time is free again.');
    }

    private function stillOpen(Stylist $stylist, Quote $quote, SlotGenerator $slots): bool
    {
        $stylist->load(['weeklyHours', 'blockedDates']);

        return in_array($quote->startsAt->format('H:i'), $slots->startTimes($stylist, $quote->startsAt, $quote->minutes()), true);
    }

    private function backToProfile(Stylist $stylist, string $message): RedirectResponse
    {
        return redirect()->route('stylists.show', ['stylist' => $stylist, 'tab' => 'availability'])->with('status', $message);
    }
}
