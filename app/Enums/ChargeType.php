<?php

namespace App\Enums;

enum ChargeType: string
{
    case REGISTRATION    = 'registration';
    case CONNECTION      = 'connection';
    case RECONNECTION    = 'reconnection';
    case PENALTY         = 'penalty';
    case METER_REPLACEMENT = 'meter_replacement';
    case OTHER           = 'other';

    public function label(): string
    {
        return match ($this) {
            self::REGISTRATION     => 'Registration Fee',
            self::CONNECTION       => 'Connection Fee',
            self::RECONNECTION     => 'Reconnection Fee',
            self::PENALTY          => 'Penalty',
            self::METER_REPLACEMENT => 'Meter Replacement Fee',
            self::OTHER            => 'Other',
        };
    }
}
