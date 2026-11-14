<?php

namespace App\Models;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    /** Columns the client may sort by (whitelist, prevents arbitrary column injection). */
    public const SORTABLE = [
        'id', 'shipment_number', 'current_status', 'expected_departure',
        'expected_arrival', 'estimated_arrival', 'delay_hours', 'created_at',
    ];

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
        'estimated_arrival',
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
            'estimated_arrival' => 'datetime',
            'delay_severity' => DelaySeverity::class,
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
     * Append-only chronological journey tracking events.
     */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_timestamp', 'asc');
    }

    /**
     * Operational exceptions (customs hold, damage, ...) raised for this shipment.
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderByDesc('detected_at');
    }

    /**
     * Most recent tracking milestone.
     */
    public function latestTrackingEvent()
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_timestamp');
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
     * Multi-field server-side search, filtering and sorting.
     *
     * Supported keys: search, status, carrier_id, origin_id, destination_id, mode,
     * delayed (true|false), has_exception (true), date_from, date_to (expected departure range),
     * sort, direction.
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        // 1. Keyword search (shipment/reference number, cargo description)
        if (! empty($filters['search']) && is_string($filters['search'])) {
            $search = trim($filters['search']);
            $like = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('shipment_number', 'LIKE', $like)
                    ->orWhere('cargo_type', 'LIKE', $like);
            });
        }

        // 2. Exact-match dropdown filters
        foreach (['status' => 'current_status', 'carrier_id' => 'carrier_id', 'origin_id' => 'origin_id',
            'destination_id' => 'destination_id', 'mode' => 'transport_mode'] as $input => $column) {
            if (! empty($filters[$input]) && is_scalar($filters[$input])) {
                $query->where($column, $filters[$input]);
            }
        }

        // 3. Delay filter ('true' = delayed, 'false' = on time)
        if (isset($filters['delayed']) && $filters['delayed'] !== '' && is_scalar($filters['delayed'])) {
            $query->where('is_delayed', filter_var($filters['delayed'], FILTER_VALIDATE_BOOLEAN));
        }

        // 4. Only shipments with an active exception
        if (! empty($filters['has_exception']) && filter_var($filters['has_exception'], FILTER_VALIDATE_BOOLEAN)) {
            $query->whereHas('exceptions', fn (Builder $q) => $q->active());
        }

        // 5. Expected departure date range
        if (! empty($filters['date_from']) && strtotime((string) $filters['date_from'])) {
            $query->whereDate('expected_departure', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to']) && strtotime((string) $filters['date_to'])) {
            $query->whereDate('expected_departure', '<=', $filters['date_to']);
        }

        // 6. Sorting (whitelisted)
        $sort = $filters['sort'] ?? null;
        if (is_string($sort) && in_array($sort, self::SORTABLE, true)) {
            $direction = strtolower((string) ($filters['direction'] ?? 'asc')) === 'desc' ? 'desc' : 'asc';
            $query->orderBy($sort, $direction)->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        return $query;
    }

    /** Shipments that are neither delivered nor cancelled. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('current_status', [ShipmentStatus::DELIVERED->value, ShipmentStatus::CANCELLED->value]);
    }

    /**
     * Data for the Leaflet map: origin, destination and every tracking point that has coordinates.
     * Expects `origin`, `destination` and `trackingEvents` to be loaded (or loads them lazily).
     *
     * @return array{mode:string, origin:?array, destination:?array, points:array<int,array>, current:?array}
     */
    public function mapPayload(): array
    {
        $place = fn (?Location $l) => $l && $l->latitude !== null
            ? ['name' => $l->name, 'code' => $l->code, 'lat' => (float) $l->latitude, 'lng' => (float) $l->longitude]
            : null;

        $points = $this->trackingEvents
            ->filter(fn (TrackingEvent $e) => $e->latitude !== null && $e->longitude !== null)
            ->map(fn (TrackingEvent $e) => [
                'status' => $e->status->value,
                'status_label' => $e->status->label(),
                'type' => $e->event_type->value,
                'is_exception' => $e->isException(),
                'time' => $e->event_timestamp->format('Y-m-d H:i').' UTC',
                'location' => $e->location_name,
                'description' => $e->description,
                'lat' => (float) $e->latitude,
                'lng' => (float) $e->longitude,
            ])->values();

        return [
            'mode' => $this->transport_mode->value,
            'origin' => $place($this->origin),
            'destination' => $place($this->destination),
            'points' => $points->all(),
            // current location = latest valid event that carries coordinates
            'current' => $points->last(),
        ];
    }

    /**
     * Check if shipment can transition to target status.
     */
    public function canTransitionTo(ShipmentStatus $target): bool
    {
        return $this->current_status->canTransitionTo($target);
    }
}

