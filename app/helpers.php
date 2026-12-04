<?php

use App\Support\Money;

if (! function_exists('money')) {
    /** Format pesewas as "GHS 1,050". */
    function money(int $minor): string
    {
        return Money::format($minor);
    }
}
