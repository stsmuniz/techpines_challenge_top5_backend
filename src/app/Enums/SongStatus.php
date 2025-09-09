<?php

namespace App\Enums;

enum SongStatus
{
    case PENDING;
    case APPROVED;
    case REJECTED;

    public function value(): string
    {
        return match($this) {
            self::PENDING => 'PENDING',
            self::APPROVED => 'APPROVED',
            self::REJECTED => 'REJECTED',
        };
    }

    public static function values(): array
    {
        return [
            self::PENDING->value(),
            self::APPROVED->value(),
            self::REJECTED->value(),
        ];
    }
}
