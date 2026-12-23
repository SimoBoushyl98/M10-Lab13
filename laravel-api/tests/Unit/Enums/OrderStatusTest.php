<?php

namespace Tests\Unit\Enums;

use App\Enums\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cycle de vie d'une commande : logique pure, testée sans démarrer Laravel.
 */
class OrderStatusTest extends TestCase
{
    /**
     * @return array<string, array{0: OrderStatus, 1: OrderStatus, 2: bool}>
     */
    public static function transitions(): array
    {
        return [
            'pending → paid' => [OrderStatus::Pending, OrderStatus::Paid, true],
            'pending → cancelled' => [OrderStatus::Pending, OrderStatus::Cancelled, true],
            'pending → shipped (paiement sauté)' => [OrderStatus::Pending, OrderStatus::Shipped, false],
            'paid → shipped' => [OrderStatus::Paid, OrderStatus::Shipped, true],
            'paid → cancelled' => [OrderStatus::Paid, OrderStatus::Cancelled, true],
            'paid → pending (retour arrière)' => [OrderStatus::Paid, OrderStatus::Pending, false],
            'shipped → cancelled (déjà expédiée)' => [OrderStatus::Shipped, OrderStatus::Cancelled, false],
            'cancelled → paid (définitive)' => [OrderStatus::Cancelled, OrderStatus::Paid, false],
        ];
    }

    #[DataProvider('transitions')]
    public function test_allows_only_forward_transitions(OrderStatus $from, OrderStatus $to, bool $allowed): void
    {
        $this->assertSame($allowed, $from->canTransitionTo($to));
    }
}
