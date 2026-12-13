<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Livewire/Studio/AvailabilityEditor.php
 * AI Contribution: 70% AI-Assisted | 30% Independent Work
 *
 * AI-Assisted Sections:
 *   - What: AI generated the Livewire component state, actions and render() method.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts handled the expected path well but missed some edge
 *     cases (tampered or non-scalar input, double submits, missing ownership checks), so every
 *     change was reviewed, run against the Pest test suite and tested by hand in the browser
 *     before it was committed.
 *
 * Independent Contribution:
 *   - What: I specified and drove how the calendar, search filters and availability editor
 *     should behave, from my prototype. I also reviewed, tested and debugged this file by hand
 *     before each commit.
 *   - Why: so that the feature matches how the real client, Visions Braid Bar, works, and so
 *     that I understand, can defend and can maintain every part of the code I submit.
 */

namespace App\Livewire\Studio;

use App\Livewire\Concerns\PagesThroughMonths;
use App\Models\Stylist;
use App\Models\WeeklyHour;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

/**
 * The stylist's availability page (prototype dashboard "Availability" tab):
 * working days, one first-start and last-finish time for those days, and a calendar
 * to block days off. Every change is saved straight away, as in the prototype.
 *
 * The stylist is always the signed-in user's own page, looked up on every request,
 * so one stylist can never change another's hours.
 */
class AvailabilityEditor extends Component
{
    use PagesThroughMonths;

    /** First start options (H:i => label). */
    public const STARTS = ['06:00', '07:00', '08:00', '09:00', '10:00', '11:00', '12:00'];

    /** Last finish options. */
    public const ENDS = ['14:00', '15:00', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00', '22:00'];

    public string $start = '09:00';

    public string $end = '18:00';

    public ?string $saved = null;

    public function mount(): void
    {
        $hours = $this->stylist()->weeklyHours->first();
        if ($hours) {
            $this->start = substr($hours->start_time, 0, 5);
            $this->end = substr($hours->end_time, 0, 5);
        }
    }

    public function toggleDay(int $weekday): void
    {
        abort_unless($weekday >= 0 && $weekday <= 6, 422);
        $stylist = $this->stylist();

        $existing = $stylist->weeklyHours()->where('weekday', $weekday)->first();
        if ($existing) {
            $existing->delete();
        } else {
            $stylist->weeklyHours()->create(['weekday' => $weekday, 'start_time' => $this->start, 'end_time' => $this->end]);
        }

        $this->saved = WeeklyHour::DAY_NAMES[$weekday].($existing ? ' is now a day off.' : ' is now a working day.');
    }

    public function updatedStart(): void
    {
        $this->saveTimes();
    }

    public function updatedEnd(): void
    {
        $this->saveTimes();
    }

    private function saveTimes(): void
    {
        $this->validate([
            'start' => ['required', 'in:'.implode(',', self::STARTS)],
            'end' => ['required', 'in:'.implode(',', self::ENDS), 'after:start'],
        ], [
            'end.after' => 'Last finish must be after the first start.',
        ]);

        $this->stylist()->weeklyHours()->update(['start_time' => $this->start, 'end_time' => $this->end]);
        $this->saved = 'Hours saved.';
    }

    public function toggleBlocked(string $date): void
    {
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? CarbonImmutable::createFromFormat('!Y-m-d', $date) : null;
        abort_unless($day && $day->toDateString() === $date, 422);

        // Only days a customer could book can be blocked: from tomorrow to the end of the window.
        $slots = app(SlotGenerator::class);
        $first = $slots->firstBookableDay();
        if ($day->lt($first) || $day->gt($first->addDays((int) config('visions.booking.horizon_days')))) {
            return;
        }

        $stylist = $this->stylist();
        DB::transaction(function () use ($stylist, $day) {
            $deleted = $stylist->blockedDates()->whereDate('date', $day)->delete();
            if (! $deleted) {
                $stylist->blockedDates()->create(['date' => $day->toDateString()]);
            }
            $this->saved = $day->format('l j F').($deleted ? ' is open again.' : ' is blocked.');
        });
    }

    private function stylist(): Stylist
    {
        $stylist = auth()->user()?->stylist;
        abort_unless($stylist, 404);

        return $stylist->load(['weeklyHours', 'blockedDates']);
    }

    public function render(SlotGenerator $slots): View
    {
        $stylist = $this->stylist();
        $working = $stylist->weeklyHours->pluck('weekday')->all();
        $blocked = $stylist->blockedDates->map(fn ($b) => $b->date->toDateString())->all();
        $first = $slots->firstBookableDay();
        $last = $first->addDays((int) config('visions.booking.horizon_days'));

        $days = array_map(function (?CarbonImmutable $day) use ($working, $blocked, $first, $last) {
            if (! $day) {
                return null;
            }
            $key = $day->toDateString();
            $inWindow = $day->gte($first) && $day->lte($last);
            $isBlocked = in_array($key, $blocked, true);
            $state = ! $inWindow ? 'past' : ($isBlocked ? 'blocked' : (in_array($day->dayOfWeek, $working, true) ? 'open' : 'closed'));

            return [
                'key' => $key,
                'n' => $day->day,
                'state' => $state,
                'aria' => $day->format('l j F Y').match ($state) {
                    'blocked' => ', blocked. Select to open it again.',
                    'open' => ', open. Select to block it.',
                    'closed' => ', not a working day',
                    default => ', cannot be changed',
                },
            ];
        }, $this->monthCells());

        return view('livewire.studio.availability-editor', [
            'stylist' => $stylist,
            'working' => $working,
            'days' => $days,
            'title' => $this->monthStart()->format('F Y'),
            'canGoBack' => $this->monthOffset > 0,
            'canGoForward' => $this->monthOffset < $this->lastMonthOffset(),
        ]);
    }
}
