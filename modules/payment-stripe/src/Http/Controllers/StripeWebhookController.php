<?php

declare(strict_types=1);

namespace Acme\PaymentStripe\Http\Controllers;

use Acme\Engine\Domain\Orders\Order;
use Acme\Engine\Domain\Orders\OrderStateMachine;
use Acme\Engine\Support\Hook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;

final class StripeWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $secret = (string) (config('payment-stripe.webhook_secret') ?? env('STRIPE_WEBHOOK_SECRET'));
        $payload = $request->getContent();
        $sig = $request->header('Stripe-Signature', '');

        try {
            $event = $secret !== ''
                ? Webhook::constructEvent($payload, (string) $sig, $secret)
                : json_decode($payload, false, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            Log::warning('[payment-stripe] webhook signature failed', ['error' => $e->getMessage()]);

            return response()->json(['ok' => false], 400);
        }

        $type = $event->type ?? '';
        $object = $event->data->object ?? null;

        if ($type === 'payment_intent.succeeded' && $object) {
            $intentId = $object->id;
            $row = DB::table('stripe_payment_intents')->where('intent_id', $intentId)->first();
            if ($row) {
                DB::table('stripe_payment_intents')->where('intent_id', $intentId)
                    ->update(['status' => 'succeeded', 'updated_at' => now()]);
                $order = Order::find($row->order_id);
                if ($order && $order->status === OrderStateMachine::PENDING_PAYMENT) {
                    OrderStateMachine::transition($order, OrderStateMachine::PAID);
                    Hook::action('payment.captured', $order);
                    Hook::action('order.paid', $order);
                }
            }
        }

        return response()->json(['ok' => true]);
    }
}
