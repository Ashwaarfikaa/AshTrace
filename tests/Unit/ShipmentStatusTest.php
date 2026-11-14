<?php

namespace Tests\Unit;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public function test_happy_path_transitions_are_allowed(): void
    {
        $path = [ShipmentStatus::CREATED, ShipmentStatus::BOOKED, ShipmentStatus::PICKED_UP, ShipmentStatus::IN_TRANSIT, ShipmentStatus::DELIVERED];

        for ($i = 0; $i < count($path) - 1; $i++) {
            $this->assertTrue($path[$i]->canTransitionTo($path[$i + 1]), "{$path[$i]->value} -> {$path[$i + 1]->value}");
        }
    }

    public function test_skipping_or_reversing_is_rejected(): void
    {
        $this->assertFalse(ShipmentStatus::CREATED->canTransitionTo(ShipmentStatus::IN_TRANSIT));
        $this->assertFalse(ShipmentStatus::BOOKED->canTransitionTo(ShipmentStatus::DELIVERED));
        $this->assertFalse(ShipmentStatus::IN_TRANSIT->canTransitionTo(ShipmentStatus::BOOKED));
    }

    public function test_terminal_statuses_cannot_go_back(): void
    {
        foreach ([ShipmentStatus::DELIVERED, ShipmentStatus::CANCELLED] as $terminal) {
            $this->assertTrue($terminal->isTerminal());
            foreach (ShipmentStatus::cases() as $target) {
                $this->assertFalse($terminal->canTransitionTo($target));
            }
        }
    }

    public function test_cancel_only_before_pickup(): void
    {
        $this->assertTrue(ShipmentStatus::CREATED->canTransitionTo(ShipmentStatus::CANCELLED));
        $this->assertTrue(ShipmentStatus::BOOKED->canTransitionTo(ShipmentStatus::CANCELLED));
        $this->assertFalse(ShipmentStatus::PICKED_UP->canTransitionTo(ShipmentStatus::CANCELLED));
        $this->assertFalse(ShipmentStatus::IN_TRANSIT->canTransitionTo(ShipmentStatus::CANCELLED));
    }

    public function test_exception_workflow(): void
    {
        $this->assertTrue(ExceptionStatus::OPEN->canTransitionTo(ExceptionStatus::INVESTIGATING));
        $this->assertTrue(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::RESOLVED));
        $this->assertFalse(ExceptionStatus::RESOLVED->canTransitionTo(ExceptionStatus::OPEN));
        $this->assertFalse(ExceptionStatus::INVESTIGATING->canTransitionTo(ExceptionStatus::OPEN));
    }
}
