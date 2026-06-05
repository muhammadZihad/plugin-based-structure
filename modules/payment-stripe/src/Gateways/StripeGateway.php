<?php

declare(strict_types=1);

namespace Acme\PaymentStripe\Gateways;

use Acme\Engine\Contracts\PaymentGatewayContract;
use Acme\Engine\Domain\Orders\Order;
use Illuminate\Support\Facades\DB;
use Stripe\StripeClient;

final class StripeGateway implements PaymentGatewayContract
{
    public function key(): string
    {
        return 'stripe';
    }

    public function label(): string
    {
        return 'Credit Card (Stripe)';
    }

    public function authorize(Order $order, array $payload): array
    {
        $secret = (string) (config('payment-stripe.secret') ?? env('STRIPE_SECRET'));
        if ($secret === '') {
            return ['status' => 'failed', 'reference' => null, 'client_payload' => ['error' => 'Stripe not configured']];
        }

        $client = new StripeClient($secret);
        $intent = $client->paymentIntents->create([
            'amount' => $order->total_cents,
            'currency' => strtolower($order->currency),
            'metadata' => ['order_id' => (string) $order->id],
            'automatic_payment_methods' => ['enabled' => true],
        ]);

        // Persist into module-owned table — engine never reads this.
        DB::table('stripe_payment_intents')->insert([
            'order_id' => $order->id,
            'intent_id' => $intent->id,
            'status' => $intent->status,
            'amount_cents' => $order->total_cents,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'status' => 'pending',
            'reference' => $intent->id,
            'client_payload' => ['client_secret' => $intent->client_secret],
        ];
    }
}
