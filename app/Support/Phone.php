<?php

namespace App\Support;

/** One phone rule for sign-up, profile and checkout: US numbers, written any common way. */
final class Phone
{
    /** Digits, spaces, brackets, dots and dashes, optional leading +, e.g. (301) 555-0123 or +1 301 555 0123. */
    public const PATTERN = '/^\+?[0-9 ().-]{10,20}$/';

    public const EXAMPLE = '(301) 555-0123';

    public static function rule(): string
    {
        return 'regex:'.self::PATTERN;
    }

    public static function message(): string
    {
        return 'Please enter a valid phone number, for example '.self::EXAMPLE.'.';
    }
}
