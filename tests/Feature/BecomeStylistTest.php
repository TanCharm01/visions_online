<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/BecomeStylistTest.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Pest test code: set-up with factories, HTTP calls and assertions.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove the scenarios this file must prove (what each page and rule
 *     has to do for the client). I also reviewed, tested and debugged this file by hand before
 *     each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\Stylist;
use App\Models\StylistApplication;
use App\Models\User;
use App\Notifications\ApplicationDecided;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Notification::fake();
    Storage::fake(config('visions.uploads.disk'));
    $this->customer = User::factory()->customer()->create(['name' => 'Efua Owusu', 'email' => 'efua@example.com']);
    $this->admin = User::factory()->admin()->create();
});

function applicationForm(array $overrides = []): array
{
    return array_merge([
        'business_name' => 'Efua Natural Roots',
        'owner_name' => 'Efua Owusu',
        'email' => 'efua@example.com',
        'phone' => '(301) 555-0199',
        'categories' => ['Natural Hair', 'Twists & Locs'],
        'offers_studio' => '1',
        'offers_house_call' => '1',
        'area' => 'Alexandria',
        'bio' => 'Eight years caring for natural hair and locs.',
        'photos' => [UploadedFile::fake()->image('work.jpg', 800, 800)],
    ], $overrides);
}

test('guests see the page and are asked to sign up, then come back here', function () {
    $this->get(route('become'))->assertOk()->assertSee('Create an account')->assertDontSee('Submit application');
    expect(session('url.intended'))->toBe(route('become'));

    $this->post(route('become.store'), applicationForm())->assertRedirect(route('login'));
});

test('a customer applies with photos', function () {
    $this->actingAs($this->customer)->get(route('become'))->assertOk()->assertSee('Submit application');

    $this->post(route('become.store'), applicationForm())->assertRedirect(route('become'));

    $app = StylistApplication::sole();
    expect($app->status)->toBe(ApplicationStatus::Pending)
        ->and($app->user_id)->toBe($this->customer->id)
        ->and($app->categories)->toBe(['Natural Hair', 'Twists & Locs'])
        ->and($app->offers_house_call)->toBeTrue()
        ->and($app->photos)->toHaveCount(1);
    Storage::disk(config('visions.uploads.disk'))->assertExists($app->photos->first()->path);

    // While it's waiting, the page says so instead of showing the form again.
    $this->get(route('become'))->assertSee('Application received')->assertDontSee('Submit application');
    $this->post(route('become.store'), applicationForm());
    expect(StylistApplication::count())->toBe(1);
});

test('the application is validated', function () {
    $this->actingAs($this->customer)->post(route('become.store'), applicationForm([
        'business_name' => '', 'categories' => [], 'area' => 'Atlantis', 'bio' => 'short', 'phone' => 'call me',
    ]))->assertSessionHasErrors(['business_name', 'categories', 'area', 'bio', 'phone']);

    $this->post(route('become.store'), applicationForm(['offers_studio' => '0', 'offers_house_call' => '0']))
        ->assertSessionHasErrors('offers_studio');

    expect(StylistApplication::count())->toBe(0);
});

test('stylists and admins cannot apply', function () {
    $stylistUser = Stylist::factory()->create()->user;

    $this->actingAs($stylistUser)->get(route('become'))->assertSee("You're already a Visions stylist", false);
    $this->post(route('become.store'), applicationForm())->assertForbidden();
    $this->actingAs($this->admin)->post(route('become.store'), applicationForm())->assertForbidden();
});

test('approving creates the stylist page, copies photos and upgrades the account', function () {
    $this->actingAs($this->customer)->post(route('become.store'), applicationForm());
    $app = StylistApplication::sole();

    $this->actingAs($this->admin)->get(route('admin.applications.index'))->assertOk()->assertSee('Efua Natural Roots');
    $this->post(route('admin.applications.approve', $app))->assertRedirect()->assertSessionHas('status');

    $app->refresh();
    $stylist = $this->customer->fresh()->stylist;
    expect($app->status)->toBe(ApplicationStatus::Approved)
        ->and($app->reviewed_by)->toBe($this->admin->id)
        ->and($app->stylist_id)->toBe($stylist->id)
        ->and($this->customer->fresh()->role)->toBe(Role::Stylist)
        ->and($stylist->business_name)->toBe('Efua Natural Roots')
        ->and($stylist->slug)->toBe('efua-natural-roots')
        ->and($stylist->area)->toBe('Alexandria')
        ->and((float) $stylist->commission_rate)->toBe((float) config('visions.commission.default_percent'))
        ->and($stylist->portfolioPhotos)->toHaveCount(1);
    Storage::disk(config('visions.uploads.disk'))->assertExists($stylist->portfolioPhotos->first()->path);

    Notification::assertSentTo(new AnonymousNotifiable, ApplicationDecided::class,
        fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'efua@example.com' && $n->application->is($app));

    // Not listed until she adds a service; her dashboard tells her what's missing.
    expect(Stylist::query()->listed()->whereKey($stylist->id)->exists())->toBeFalse();
    $this->actingAs($this->customer->fresh())->get(route('studio.overview'))->assertOk()->assertSee("Clients can't book you yet", false);

    // A second approve does nothing.
    $this->actingAs($this->admin)->post(route('admin.applications.approve', $app))->assertSessionHas('status', fn ($m) => str_contains($m, 'already'));
    expect(Stylist::where('user_id', $this->customer->id)->count())->toBe(1);
});

test('slugs stay unique', function () {
    Stylist::factory()->create(['slug' => 'efua-natural-roots']);
    $this->actingAs($this->customer)->post(route('become.store'), applicationForm());

    $this->actingAs($this->admin)->post(route('admin.applications.approve', StylistApplication::sole()));
    expect($this->customer->fresh()->stylist->slug)->toBe('efua-natural-roots-2');
});

test('rejecting emails the reason and lets her apply again', function () {
    $this->actingAs($this->customer)->post(route('become.store'), applicationForm());
    $app = StylistApplication::sole();

    $this->actingAs($this->admin)->post(route('admin.applications.reject', $app), ['note' => 'Please add more photos of finished styles.'])
        ->assertSessionHas('status');

    expect($app->fresh()->status)->toBe(ApplicationStatus::Rejected)
        ->and($this->customer->fresh()->role)->toBe(Role::Customer);
    Notification::assertSentTo(new AnonymousNotifiable, ApplicationDecided::class);

    $this->actingAs($this->customer)->get(route('become'))
        ->assertSee('Please add more photos of finished styles.')->assertSee('Submit application');
});

test('only admins can decide applications', function () {
    $this->actingAs($this->customer)->post(route('become.store'), applicationForm());
    $app = StylistApplication::sole();

    $this->post(route('admin.applications.approve', $app))->assertForbidden();
    expect($app->fresh()->status)->toBe(ApplicationStatus::Pending);
});
