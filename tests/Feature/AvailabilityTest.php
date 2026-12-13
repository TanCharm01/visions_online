<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: tests/Feature/AvailabilityTest.php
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

use App\Livewire\AvailabilityCalendar;
use App\Livewire\BookingCard;
use App\Livewire\Studio\AvailabilityEditor;
use App\Models\Stylist;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

beforeEach(function () {
    Carbon::setTestNow('2026-12-02 10:00'); // a Wednesday
    config(['visions.catalogue.default_length' => 'shoulder']); // no extra time unless a test asks
});

afterEach(fn () => Carbon::setTestNow());

/*
| Customer calendar on the profile
*/

test('the profile shows the live calendar beside the booking card', function () {
    $stylist = Stylist::factory()->withHours([4])->withService(minutes: 180)->create();

    $this->get(route('stylists.show', ['stylist' => $stylist, 'tab' => 'availability']))
        ->assertOk()
        ->assertSeeLivewire(AvailabilityCalendar::class)
        ->assertSeeLivewire(BookingCard::class)
        ->assertSee('Times shown fit your 3 hrs appointment');
});

test('picking an open day lists start times that fit, and picking a time announces it', function () {
    // Thursdays 9:00 to 18:00, 6-hour service: starts 9:00 to 12:00.
    $stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->withService(minutes: 360)->create();

    Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist])
        ->call('pickDate', '2026-12-03')
        ->assertSet('date', '2026-12-03')
        ->assertViewHas('times', ['09:00', '10:00', '11:00', '12:00'])
        ->call('pickTime', '11:00')
        ->assertSet('time', '11:00')
        ->assertDispatched('slot-picked', date: '2026-12-03', time: '11:00');
});

test('closed, blocked, past and badly formed dates cannot be picked', function () {
    $stylist = Stylist::factory()->withHours([4, 5])->withService(minutes: 180)->create();
    $stylist->blockedDates()->create(['date' => '2026-12-04']);

    $calendar = Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist]);

    foreach (['2026-12-05', '2026-12-04', '2026-11-26', 'not-a-date', '2026-02-31'] as $date) {
        $calendar->call('pickDate', $date)->assertSet('date', null);
    }
});

test('a time that does not fit the chosen day is refused', function () {
    $stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->withService(minutes: 360)->create();

    Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist])
        ->call('pickDate', '2026-12-03')
        ->call('pickTime', '13:00') // would end at 19:00
        ->assertSet('time', null)
        ->assertNotDispatched('slot-picked');
});

test('a longer hair length adds time and drops a start that no longer fits', function () {
    $stylist = Stylist::factory()->withHours([4], '09:00', '18:00')->withService(minutes: 360)->create();

    Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist])
        ->call('pickDate', '2026-12-03')
        ->call('pickTime', '12:00')
        ->dispatch('quote-changed', serviceId: $stylist->services()->first()->id, length: 'knee') // from the booking card: + 1 hr 30 min, last start 10:00
        ->assertSet('time', null)
        ->assertDispatched('slot-picked', date: '2026-12-03', time: null)
        ->assertSet('date', '2026-12-03')
        ->assertViewHas('times', ['09:00', '10:00']);
});

test('the open days in the month follow working days and blocks', function () {
    $stylist = Stylist::factory()->withHours([4])->withService(minutes: 180)->create(); // Thursdays
    $stylist->blockedDates()->create(['date' => '2026-12-10']);

    $open = Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist])
        ->viewData('days');
    $open = collect($open)->filter()->where('open', true)->pluck('key')->all();

    expect($open)->toBe(['2026-12-03', '2026-12-17', '2026-12-24', '2026-12-31']);
});

test('months page from now to the end of the booking window', function () {
    $stylist = Stylist::factory()->withHours([4])->withService()->create();

    Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist])
        ->call('previousMonth')->assertSet('monthOffset', 0)
        ->call('nextMonth')->call('nextMonth')->call('nextMonth')->call('nextMonth')->call('nextMonth')
        ->assertSet('monthOffset', 3) // 2 Dec + 90 days falls in March
        ->assertViewHas('title', 'March 2027');
});

/*
| Stylist availability page
*/

function stylistUser(array $weekdays = [1, 2, 3, 4, 5]): array
{
    $stylist = Stylist::factory()->withHours($weekdays, '09:00', '18:00')->withService()->create();
    $stylist->user->forceFill(['role' => 'stylist'])->save();

    return [$stylist->user->fresh(), $stylist];
}

test('a stylist opens her availability page; other roles cannot', function () {
    [$user] = stylistUser();

    $this->actingAs($user)->get(route('studio.availability'))->assertOk()->assertSeeLivewire(AvailabilityEditor::class);
    $this->actingAs(User::factory()->customer()->create())->get(route('studio.availability'))->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('studio.availability'))->assertForbidden();
});

test('a stylist without a page yet sees a note instead of the editor', function () {
    $this->actingAs(User::factory()->stylist()->create())
        ->get(route('studio.availability'))
        ->assertOk()
        ->assertDontSeeLivewire(AvailabilityEditor::class)
        ->assertSee('has not been set up yet');
});

test('toggling a weekday opens or closes it', function () {
    [$user, $stylist] = stylistUser([1, 2, 3, 4, 5]);

    Livewire::actingAs($user)->test(AvailabilityEditor::class)
        ->call('toggleDay', 6)
        ->call('toggleDay', 1);

    expect($stylist->weeklyHours()->pluck('weekday')->all())->toBe([2, 3, 4, 5, 6]);
});

test('changing hours updates every working day, and last finish must be after the start', function () {
    [$user, $stylist] = stylistUser([1, 2]);

    Livewire::actingAs($user)->test(AvailabilityEditor::class)
        ->assertSet('start', '09:00')
        ->set('start', '08:00')
        ->set('end', '20:00')
        ->assertHasNoErrors();

    expect($stylist->weeklyHours()->get()->map(fn ($h) => [substr($h->start_time, 0, 5), substr($h->end_time, 0, 5)])->unique()->all())
        ->toBe([['08:00', '20:00']]);

    Livewire::actingAs($user)->test(AvailabilityEditor::class)
        ->set('start', '12:00')
        ->set('end', '14:00')
        ->set('end', '03:00')
        ->assertHasErrors('end');
});

test('clicking a date blocks it and clicking again reopens it, and the customer calendar follows', function () {
    [$user, $stylist] = stylistUser([4]);

    $editor = Livewire::actingAs($user)->test(AvailabilityEditor::class)->call('toggleBlocked', '2026-12-03');
    expect($stylist->blockedDates()->count())->toBe(1);

    Livewire::test(AvailabilityCalendar::class, ['stylist' => $stylist->fresh()])
        ->call('pickDate', '2026-12-03')->assertSet('date', null);

    $editor->call('toggleBlocked', '2026-12-03');
    expect($stylist->blockedDates()->count())->toBe(0);
});

test('today, past dates and dates beyond the window cannot be blocked', function () {
    [$user, $stylist] = stylistUser([0, 1, 2, 3, 4, 5, 6]);

    Livewire::actingAs($user)->test(AvailabilityEditor::class)
        ->call('toggleBlocked', '2026-12-02')
        ->call('toggleBlocked', '2026-11-20')
        ->call('toggleBlocked', '2027-08-01');

    expect($stylist->blockedDates()->count())->toBe(0);
});

test('a stylist only ever changes her own page', function () {
    [$user, $mine] = stylistUser([4]);
    [, $other] = stylistUser([4]);

    Livewire::actingAs($user)->test(AvailabilityEditor::class)
        ->call('toggleBlocked', '2026-12-03')
        ->call('toggleDay', 6);

    expect($mine->blockedDates()->count())->toBe(1)
        ->and($other->blockedDates()->count())->toBe(0)
        ->and($other->weeklyHours()->pluck('weekday')->all())->toBe([4]);
});
