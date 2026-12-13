<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Http/Controllers/Studio/ServiceController.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the stylist dashboard controller actions and queries.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove what a stylist needs to manage day to day, and the dashboard
 *     design from my prototype. I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Http\Controllers\Studio;

use App\Http\Controllers\Controller;
use App\Http\Requests\Studio\ServiceRequest;
use App\Models\Service;
use App\Support\Art;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Stylist "Services & prices". Bookings keep their own copy of the service name,
 * price and add-ons, so editing or deleting a service never changes past bookings.
 */
class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        $stylist = $request->user()->stylist ?? abort(404);

        return view('studio.services.index', [
            'stylist' => $stylist,
            'services' => $stylist->services()->withCount('addons')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        $request->user()->stylist ?? abort(404);

        return view('studio.services.form', ['service' => new Service(['is_active' => true, 'category' => 'Braids'])]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $stylist = $request->user()->stylist;

        $service = DB::transaction(function () use ($request, $stylist) {
            $service = $stylist->services()->make($request->serviceData());
            $service->art_key = Art::forCategory($service->category);
            $service->sort = (int) $stylist->services()->max('sort') + 1;
            $service->save();
            $service->addons()->createMany($request->addonData());

            return $service;
        });

        return redirect()->route('studio.services.index')->with('status', "{$service->name} was added.");
    }

    public function edit(Service $service): View
    {
        Gate::authorize('update', $service);

        return view('studio.services.form', ['service' => $service->load('addons')]);
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        DB::transaction(function () use ($request, $service) {
            $service->fill($request->serviceData());
            if ($service->isDirty('category')) {
                $service->art_key = Art::forCategory($service->category);
            }
            $service->save();

            // Add-ons are replaced as a set; past bookings keep their own copies.
            $service->addons()->delete();
            $service->addons()->createMany($request->addonData());
        });

        return redirect()->route('studio.services.index')->with('status', "{$service->name} was saved.");
    }

    public function toggle(Service $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->forceFill(['is_active' => ! $service->is_active])->save();

        return back()->with('status', $service->is_active
            ? "{$service->name} is visible on your page."
            : "{$service->name} is hidden from your page.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        Gate::authorize('delete', $service);

        $service->delete();

        return redirect()->route('studio.services.index')->with('status', "{$service->name} was deleted. Existing bookings for it are not affected.");
    }
}
