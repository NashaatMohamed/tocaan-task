<?php

declare(strict_types=1);

namespace App\Domain\Payment\Enums;

enum PaymentStatus: int
{
    case Pending    = 1;
    case Processing = 2;
    case Completed  = 3;
    case Failed     = 4;

    public function label(): string
    {
        return match ($this) {
            self::Pending    => 'pending',
            self::Processing => 'processing',
            self::Completed  => 'completed',
            self::Failed     => 'failed',
        };
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Completed, self::Failed => true,
            default                       => false,
        };
    }

    public function isSuccessful(): bool
    {
        return $this === self::Completed;
    }
}
