<?php

declare(strict_types=1);

namespace Acme\Engine\Contracts;

use Acme\Engine\Domain\Orders\Order;

interface PaymentGatewayContract
{
    /** Stable key under which the engine looks the gateway up. */
    public function key(): string;

    /** Human-readable label for the storefront. */
    public function label(): string;

    /**
     * Initiate a payment for the order.
     *
     * @param  array<string, mixed>  $payload  gateway-specific input from the storefront
     * @return array<string, mixed>            shape: ['status' => 'authorized'|'pending'|'failed', 'reference' => string, 'client_payload' => array]
     */
    public function authorize(Order $order, array $payload): array;
}
