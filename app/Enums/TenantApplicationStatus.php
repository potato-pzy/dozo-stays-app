<?php

namespace App\Enums;

enum TenantApplicationStatus: string
{
    case Pending = 'pending';
    case NeedsInfo = 'needs_info';
    case Rejected = 'rejected';
    case Converted = 'converted';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            self::NeedsInfo => 'Needs info',
            self::Rejected => 'Rejected',
            self::Converted => 'Converted to tenant',
        };
    }

    public function isTerminal(): bool
    {
        return $this === self::Rejected || $this === self::Converted;
    }
}
