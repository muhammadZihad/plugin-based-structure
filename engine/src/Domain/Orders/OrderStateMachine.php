<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Orders;

use RuntimeException;

final class OrderStateMachine
{
    public const PENDING = 'pending';
    public const PENDING_PAYMENT = 'pending_payment';
    public const PAID = 'paid';
    public const FULFILLED = 'fulfilled';
    public const CANCELLED = 'cancelled';
    public const REFUNDED = 'refunded';

    /** @var array<string, list<string>> */
    private const TRANSITIONS = [
        self::PENDING => [self::PENDING_PAYMENT, self::CANCELLED],
        self::PENDING_PAYMENT => [self::PAID, self::CANCELLED],
        self::PAID => [self::FULFILLED, self::REFUNDED],
        self::FULFILLED => [self::REFUNDED],
    ];

    public static function transition(Order $order, string $to): void
    {
        $allowed = self::TRANSITIONS[$order->status] ?? [];
        if (! in_array($to, $allowed, true)) {
            throw new RuntimeException("Illegal order transition: {$order->status} → {$to}");
        }
        $order->status = $to;
        $order->save();
    }
}
