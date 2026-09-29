<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OrderStatusTest extends TestCase
{
    /** @return array<string, array{OrderStatus, OrderStatus}> */
    public static function validTransitions(): array
    {
        return [
            'pending → confirmed' => [OrderStatus::Pending, OrderStatus::Confirmed],
            'pending → cancelled' => [OrderStatus::Pending, OrderStatus::Cancelled],
            'confirmed → processing' => [OrderStatus::Confirmed, OrderStatus::Processing],
            'processing → shipping' => [OrderStatus::Processing, OrderStatus::Shipping],
            'shipping → delivered' => [OrderStatus::Shipping, OrderStatus::Delivered],
            'delivered → refunded' => [OrderStatus::Delivered, OrderStatus::Refunded],
        ];
    }

    #[DataProvider('validTransitions')]
    public function test_valid_transitions_are_allowed(OrderStatus $from, OrderStatus $to): void
    {
        $this->assertTrue($from->canTransitionTo($to));
    }

    public function test_skipping_or_reversing_is_rejected(): void
    {
        $this->assertFalse(OrderStatus::Pending->canTransitionTo(OrderStatus::Delivered));
        $this->assertFalse(OrderStatus::Delivered->canTransitionTo(OrderStatus::Pending));
        $this->assertFalse(OrderStatus::Delivered->canTransitionTo(OrderStatus::Cancelled));
    }

    public function test_cancelled_and_refunded_are_final(): void
    {
        $this->assertTrue(OrderStatus::Cancelled->isFinal());
        $this->assertTrue(OrderStatus::Refunded->isFinal());
        $this->assertFalse(OrderStatus::Pending->isFinal());
    }
}
