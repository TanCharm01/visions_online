<?php

namespace App\Http\Controllers\Admin;

use App\Booking\InvalidBookingAction;
use App\Http\Controllers\Controller;
use App\Models\StylistApplication;
use App\Stylists\StylistApplications;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin "Applications": approve (creates the stylist page) or reject Become-a-stylist applications. */
class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $showAll = $request->query('show') === 'all';

        return view('admin.applications', [
            'showAll' => $showAll,
            'pendingCount' => StylistApplication::query()->pending()->count(),
            'applications' => StylistApplication::query()
                ->when(! $showAll, fn ($q) => $q->pending())
                ->with(['photos', 'user', 'stylist', 'reviewer'])
                ->latest()->latest('id')->limit(100)->get(),
        ]);
    }

    public function approve(Request $request, StylistApplication $application, StylistApplications $applications): RedirectResponse
    {
        try {
            $stylist = $applications->approve($application, $request->user());
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', "{$stylist->business_name} is approved. She can now add services and her page goes live.");
    }

    public function reject(Request $request, StylistApplication $application, StylistApplications $applications): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $applications->reject($application, $request->user(), $data['note'] ?? null);
        } catch (InvalidBookingAction $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', "{$application->business_name}'s application was not approved. They were emailed.");
    }
}
