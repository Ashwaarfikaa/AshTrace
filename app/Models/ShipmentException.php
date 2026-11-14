<?php

namespace App\Models;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentException extends Model
{
    protected $fillable = [
        'shipment_id', 'type', 'severity', 'status', 'title', 'description',
        'detected_at', 'resolved_at', 'resolution_notes', 'reported_by', 'resolved_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => ExceptionType::class,
            'severity' => ExceptionSeverity::class,
            'status' => ExceptionStatus::class,
            'detected_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class)->withTrashed();
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    /** Exceptions that still need attention (OPEN or INVESTIGATING). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', ExceptionStatus::RESOLVED->value);
    }

    /** Restrict to exceptions of shipments the user may see. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isCustomer()) {
            return $query->whereHas('shipment', fn (Builder $q) => $q->where('customer_id', $user->id));
        }

        return $query;
    }

    /** Hours between detection and resolution (null while unresolved). */
    public function resolutionHours(): ?float
    {
        if (! $this->resolved_at) {
            return null;
        }

        return round($this->detected_at->diffInMinutes($this->resolved_at, true) / 60, 1);
    }
}
