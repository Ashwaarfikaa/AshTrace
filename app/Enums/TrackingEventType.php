<?php

namespace App\Enums;

enum TrackingEventType: string
{
    case STATUS_CHANGE = 'STATUS_CHANGE'; // shipment moved to a new lifecycle status
    case CHECKPOINT = 'CHECKPOINT';       // location update, status unchanged
    case EXCEPTION = 'EXCEPTION';         // an exception was opened
    case RESOLUTION = 'RESOLUTION';       // an exception was resolved

    public function isException(): bool
    {
        return $this === self::EXCEPTION;
    }
}
