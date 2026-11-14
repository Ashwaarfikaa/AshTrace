<?php

namespace App\Models;

use App\Enums\LocationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'country_code',
        'city',
        'type',
        'latitude',
        'longitude',
        'timezone',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => LocationType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Shipments departing from this origin.
     */
    public function originShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'origin_id');
    }

    /**
     * Shipments arriving at this destination.
     */
    public function destinationShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'destination_id');
    }

    /**
     * Shipments currently stationed at this location.
     */
    public function currentShipments(): HasMany
    {
        return $this->hasMany(Shipment::class, 'current_location_id');
    }

    /**
     * Human-friendly full title (e.g. "Tanjung Priok Port (IDTPP) - Jakarta, ID").
     */
    public function getFullTitleAttribute(): string
    {
        return "{$this->name} ({$this->code}) — {$this->city}, {$this->country_code}";
    }
}

