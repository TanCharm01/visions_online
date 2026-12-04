<?php

namespace App\Enums;

enum Role: string
{
    case Customer = 'customer';
    case Stylist = 'stylist';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Stylist => 'Stylist',
            self::Admin => 'Admin',
        };
    }

    /** Named route each role lands on after logging in. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Customer => 'account',
            self::Stylist => 'studio.overview',
            self::Admin => 'admin.overview',
        };
    }
}
