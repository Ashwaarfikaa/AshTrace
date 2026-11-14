<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrackingEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_id',
        'status',
        'event_type',
        'location_id',
        'location_name',
        'latitude',
        'longitude',
        'event_timestamp',
        'estimated_arrival',
        'description',
        'remarks',
        'created_by',
        'exception_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'event_type' => TrackingEventType::class,
            'estimated_arrival' => 'datetime',
            'event_timestamp' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    /**
     * Parent shipment relation.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * Physical location checkpoint if linked to master data.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Logistics officer who recorded this checkpoint event.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Exception that triggered this event (EXCEPTION / RESOLUTION events only).
     */
    public function exception(): BelongsTo
    {
        return $this->belongsTo(ShipmentException::class, 'exception_id');
    }

    /**
     * True when the event records an operational anomaly. Driven by the explicit
     * event_type column (no more guessing from the description text).
     */
    public function isException(): bool
    {
        return $this->event_type === TrackingEventType::EXCEPTION;
    }
}
