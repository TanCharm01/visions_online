<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/Livewire/FindStylists.php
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

namespace App\Livewire;

use App\Services\StylistDirectory;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Find a stylist: search, where (studio / house call), area, maximum starting price,
 * sort and service category. Every filter is kept in the query string, so results can
 * be shared and the home page search links straight in.
 */
class FindStylists extends Component
{
    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $mode = '';

    #[Url(except: '')]
    public string $area = '';

    #[Url(except: StylistDirectory::PRICE_SLIDER_MAX)]
    public int $max = StylistDirectory::PRICE_SLIDER_MAX;

    #[Url(except: 'rec')]
    public string $sort = 'rec';

    #[Url(except: '')]
    public string $category = '';

    public function mount(): void
    {
        $this->sanitise();
    }

    public function updated(): void
    {
        $this->sanitise();
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode;
        $this->sanitise();
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
        $this->sanitise();
    }

    public function resetFilters(): void
    {
        $this->reset();
    }

    /** Drop values that are not on the lists, so a hand-edited URL cannot break the page. */
    private function sanitise(): void
    {
        $this->q = mb_substr(trim($this->q), 0, 80);
        $this->mode = in_array($this->mode, ['studio', 'house'], true) ? $this->mode : '';
        $this->area = in_array($this->area, config('visions.catalogue.areas'), true) ? $this->area : '';
        $this->category = in_array($this->category, config('visions.catalogue.categories'), true) ? $this->category : '';
        $this->sort = array_key_exists($this->sort, StylistDirectory::SORTS) ? $this->sort : 'rec';
        $this->max = max(StylistDirectory::PRICE_SLIDER_MIN, min(StylistDirectory::PRICE_SLIDER_MAX, $this->max));
    }

    public function render(StylistDirectory $directory): View
    {
        return view('livewire.find-stylists', [
            'directory' => $directory,
            'results' => $directory->search([
                'q' => $this->q,
                'mode' => $this->mode,
                'area' => $this->area,
                'max' => $this->max,
                'category' => $this->category,
                'sort' => $this->sort,
            ]),
            // The place the cards say a stylist "travels to": the chosen area, or a typed area name.
            'place' => $this->area ?: collect(config('visions.catalogue.areas'))
                ->first(fn ($a) => mb_strtolower($a) === mb_strtolower($this->q), ''),
            'modes' => ['' => 'Studio or house call', 'studio' => 'At a studio', 'house' => 'House call'],
            'sorts' => StylistDirectory::SORTS,
            'sliderMin' => StylistDirectory::PRICE_SLIDER_MIN,
            'sliderMax' => StylistDirectory::PRICE_SLIDER_MAX,
        ]);
    }
}
