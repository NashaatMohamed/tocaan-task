<?php

declare(strict_types=1);

namespace App\Domain\Order\Enums;

enum OrderStatus: int
{
    case Pending   = 1;
    case Confirmed = 2;
    case Cancelled = 3;
    case Completed = 4;

    public function label(): string
    {
        return match ($this) {
            self::Pending   => 'pending',
            self::Confirmed => 'confirmed',
            self::Cancelled => 'cancelled',
            self::Completed => 'completed',
        };
    }
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending   => in_array($next, [self::Confirmed, self::Cancelled], true),
            self::Confirmed => in_array($next, [self::Completed, self::Cancelled], true),
            self::Cancelled => false, 
            self::Completed => false,
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Cancelled, self::Completed => true,
            default                          => false,
        };
    }

    public function allowsPayment(): bool
    {
        return $this === self::Confirmed;
    }
}
