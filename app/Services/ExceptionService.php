<?php

namespace App\Services;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected TrackingService $tracking,
        protected EtaService $eta,
        protected NotificationService $notifications,
        protected AuditLogger $audit,
    ) {}

    /**
     * Open a new exception for a shipment.
     * Side effects: timeline event (EXCEPTION), optional new ETA, ETA/delay refresh, audit log, notifications.
     *
     * @param  array{type:string,severity:string,title:string,description:string,detected_at?:?string,new_estimated_arrival?:?string}  $data
     */
    public function open(Shipment $shipment, array $data, User $reporter): ShipmentException
    {
        if ($shipment->current_status === ShipmentStatus::CANCELLED) {
            throw ValidationException::withMessages([
                'type' => 'Exceptions cannot be opened for a cancelled shipment.',
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $reporter) {
            $type = ExceptionType::from($data['type']);
            $severity = ExceptionSeverity::from($data['severity']);

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $type,
                'severity' => $severity,
                'status' => ExceptionStatus::OPEN,
                'title' => trim($data['title']),
                'description' => trim($data['description']),
                'detected_at' => ! empty($data['detected_at']) ? Carbon::parse($data['detected_at'])->utc() : now(),
                'reported_by' => $reporter->id,
            ]);

            $newEta = ! empty($data['new_estimated_arrival']) ? Carbon::parse($data['new_estimated_arrival'])->utc() : null;

            $this->tracking->recordSystemEvent(
                $shipment,
                TrackingEventType::EXCEPTION,
                "{$type->label()} ({$severity->value}): {$exception->title}",
                $reporter,
                $exception,
                $newEta,
            );

            // A new carrier ETA (e.g. customs hold pushes arrival back) changes the delay calculation.
            $this->eta->refresh($shipment->fresh());

            $this->audit->log(
                'exception.opened',
                $exception,
                "Exception {$type->value} ({$severity->value}) opened for {$shipment->shipment_number}.",
                [],
                ['type' => $type->value, 'severity' => $severity->value, 'status' => ExceptionStatus::OPEN->value],
                $reporter,
            );

            $this->notifications->shipmentAlert(
                $shipment,
                'exception',
                "Exception: {$shipment->shipment_number}",
                "{$type->label()} reported on shipment {$shipment->shipment_number}: {$exception->title}",
                audience: 'both',
                level: $severity === ExceptionSeverity::HIGH ? 'danger' : 'warning',
            );

            return $exception->load(['shipment', 'reporter']);
        });
    }

    /**
     * Update severity and/or move the exception through OPEN -> INVESTIGATING -> RESOLVED.
     *
     * @param  array{status?:string,severity?:string,resolution_notes?:?string}  $data
     */
    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        if ($exception->status === ExceptionStatus::RESOLVED) {
            throw ValidationException::withMessages([
                'status' => 'This exception is already resolved. Open a new exception if the problem reoccurs.',
            ]);
        }

        return DB::transaction(function () use ($exception, $data, $actor) {
            $current = $exception->status;
            $target = isset($data['status']) ? ExceptionStatus::from($data['status']) : $current;

            if ($target !== $current && ! $current->canTransitionTo($target)) {
                throw ValidationException::withMessages([
                    'status' => "Invalid exception transition from [{$current->value}] to [{$target->value}].",
                ]);
            }

            if ($target === ExceptionStatus::RESOLVED && blank($data['resolution_notes'] ?? $exception->resolution_notes)) {
                throw ValidationException::withMessages([
                    'resolution_notes' => 'Resolution notes are required to resolve an exception.',
                ]);
            }

            $exception->fill([
                'status' => $target,
                'severity' => isset($data['severity']) ? ExceptionSeverity::from($data['severity']) : $exception->severity,
                'resolution_notes' => array_key_exists('resolution_notes', $data) ? $data['resolution_notes'] : $exception->resolution_notes,
            ]);

            if ($target === ExceptionStatus::RESOLVED) {
                $exception->resolved_at = now();
                $exception->resolved_by = $actor->id;
            }

            $exception->save();

            $shipment = $exception->shipment;

            if ($target === ExceptionStatus::RESOLVED) {
                $this->tracking->recordSystemEvent(
                    $shipment,
                    TrackingEventType::RESOLUTION,
                    "Resolved: {$exception->type->label()} - {$exception->title}",
                    $actor,
                    $exception,
                );
            }

            $this->audit->logChanges(
                $target === ExceptionStatus::RESOLVED ? 'exception.resolved' : 'exception.updated',
                $exception,
                "Exception #{$exception->id} on {$shipment->shipment_number} updated ({$current->value} -> {$target->value}).",
                $actor,
            );

            if ($target !== $current) {
                $this->notifications->shipmentAlert(
                    $shipment,
                    'exception',
                    "Exception {$target->value}: {$shipment->shipment_number}",
                    "{$exception->type->label()} on shipment {$shipment->shipment_number} is now {$target->value}.",
                    audience: 'customer',
                    level: $target === ExceptionStatus::RESOLVED ? 'success' : 'info',
                );
            }

            return $exception->fresh(['shipment', 'reporter', 'resolver']);
        });
    }
}
