<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public const TABS = ['upcoming' => 'Upcoming bookings', 'previous' => 'Previous bookings', 'profile' => 'Profile'];

    public function show(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'upcoming';
        $user = $request->user();

        $upcoming = $user->bookings()->upcoming()->with('stylist')->get();
        $previous = $tab === 'previous'
            ? $user->bookings()->whereNotIn('id', $upcoming->modelKeys())->with('stylist')->latest('starts_at')->limit(50)->get()
            : collect();

        return view('account.show', [
            'user' => $user,
            'tab' => $tab,
            'tabs' => self::TABS,
            'upcoming' => $upcoming,
            'previous' => $previous,
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return redirect()->route('account', ['tab' => 'profile'])->with('status', 'Profile saved');
    }
}
