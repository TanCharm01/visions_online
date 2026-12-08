<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case DepositPaid = 'deposit_paid';
    case PaidInFull = 'paid_in_full';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Awaiting payment',
            self::DepositPaid => 'Deposit paid',
            self::PaidInFull => 'Paid in full',
            self::Refunded => 'Refunded',
        };
    }
}
