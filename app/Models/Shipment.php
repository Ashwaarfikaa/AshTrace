<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_id',
        'destination_id',
        'current_location_id',
        'cargo_type',
        'transport_mode',
        'total_weight_kg',
        'total_volume_cbm',
        'expected_departure',
        'expected_arrival',
        'actual_departure',
        'actual_arrival',
        'current_status',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'delay_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'current_status' => ShipmentStatus::class,
            'transport_mode' => TransportMode::class,
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'actual_departure' => 'datetime',
            'actual_arrival' => 'datetime',
            'total_weight_kg' => 'decimal:2',
            'total_volume_cbm' => 'decimal:2',
            'is_delayed' => 'boolean',
            'delay_hours' => 'integer',
        ];
    }

    /**
     * Customer who owns this cargo shipment.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * Logistics carrier assigned to transport.
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class, 'carrier_id');
    }

    /**
     * Departure origin port or hub.
     */
    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    /**
     * Arrival destination port or hub.
     */
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    /**
     * Current checkpoint location.
     */
    public function currentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    /**
     * Items contained within this shipment.
     */
    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Scope query to only what the given user is allowed to access.
     * Customers only see their own shipments; Operators and Admins see all.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }

        return $query;
    }

    /**
     * Multi-field server-side search and filtering.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        // 1. Keyword search (Shipment number or cargo description)
        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $q) use ($search) {
                $q->where('shipment_number', 'LIKE', "%{$search}%")
                  ->orWhere('cargo_type', 'LIKE', "%{$search}%");
            });
        }

        // 2. Status filter
        if (! empty($filters['status'])) {
            $query->where('current_status', $filters['status']);
        }

        // 3. Carrier filter
        if (! empty($filters['carrier_id'])) {
            $query->where('carrier_id', $filters['carrier_id']);
        }

        // 4. Transport mode filter
        if (! empty($filters['mode'])) {
            $query->where('transport_mode', $filters['mode']);
        }

        // 5. Delay filter ('delayed' or 'on_time')
        if (isset($filters['delayed']) && $filters['delayed'] !== '') {
            $isDelayed = filter_var($filters['delayed'], FILTER_VALIDATE_BOOLEAN);
            $query->where('is_delayed', $isDelayed);
        }

        return $query;
    }

    /**
     * Check if shipment can transition to target status.
     */
    public function canTransitionTo(ShipmentStatus $target): bool
    {
        return $this->current_status->canTransitionTo($target);
    }
}
