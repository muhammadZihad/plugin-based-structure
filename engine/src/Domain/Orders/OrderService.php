<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Orders;

use Acme\Engine\Domain\Cart\Cart;
use Acme\Engine\Registries\PaymentGatewayRegistry;
use Acme\Engine\Support\Hook;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class OrderService
{
    public function __construct(
        private readonly PaymentGatewayRegistry $gateways,
    ) {}

    /**
     * Create an order from a cart, authorize payment via the chosen gateway.
     *
     * @param  array<string, mixed>  $paymentPayload
     * @return array{order: Order, payment: array<string, mixed>}
     */
    public function checkout(Cart $cart, string $gatewayKey, ?int $userId, array $paymentPayload): array
    {
        if ($cart->items->isEmpty()) {
            throw new RuntimeException('Cart is empty.');
        }
        if (! $this->gateways->has($gatewayKey)) {
            throw new RuntimeException("Unknown payment gateway: {$gatewayKey}");
        }

        return DB::transaction(function () use ($cart, $gatewayKey, $userId, $paymentPayload): array {
            $order = Order::create([
                'user_id' => $userId,
                'status' => OrderStateMachine::PENDING,
                'total_cents' => $cart->totalCents(),
                'currency' => 'USD',
                'payment_gateway' => $gatewayKey,
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'sku' => $item->product->sku,
                    'name' => $item->product->name,
                    'quantity' => $item->quantity,
                    'unit_price_cents' => $item->unit_price_cents,
                ]);
            }

            OrderStateMachine::transition($order, OrderStateMachine::PENDING_PAYMENT);

            $gateway = $this->gateways->get($gatewayKey);
            $result = $gateway->authorize($order, $paymentPayload);

            $order->payment_reference = $result['reference'] ?? null;
            $order->save();

            if (($result['status'] ?? null) === 'authorized') {
                OrderStateMachine::transition($order, OrderStateMachine::PAID);
                Hook::action('payment.captured', $order);
                Hook::action('order.paid', $order);
            }

            // Clear cart
            $cart->items()->delete();
            $cart->delete();

            Hook::action('order.created', $order);

            return ['order' => $order->fresh('items'), 'payment' => $result];
        });
    }
}
