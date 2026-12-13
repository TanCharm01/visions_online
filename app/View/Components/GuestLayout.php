<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: app/View/Components/GuestLayout.php
 * AI Contribution: 0% AI / 100% Laravel Framework
 * This is an unmodified default file from the Laravel 13 / Breeze skeleton. No AI-generated
 * and no independent changes were made to it; it is kept as shipped by the framework.
 */

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
