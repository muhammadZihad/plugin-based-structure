<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Controllers\Api;

use Acme\Engine\Domain\Cart\Cart;
use Acme\Engine\Domain\Orders\OrderService;
use Acme\Engine\Http\Requests\CheckoutRequest;
use Acme\Engine\Http\Resources\OrderResource;
use Acme\Engine\Registries\PaymentGatewayRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

final class CheckoutController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentGatewayRegistry $gateways,
    ) {}

    /** Engine iterates the registry — never names a specific module. */
    public function paymentMethods(): JsonResponse
    {
        return response()->json([
            'methods' => array_map(
                fn ($g) => ['key' => $g->key(), 'label' => $g->label()],
                $this->gateways->all(),
            ),
        ]);
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $cart = Cart::with('items.product')->where('token', $request->input('cart_token'))->firstOrFail();

        $result = $this->orders->checkout(
            $cart,
            $request->input('gateway'),
            $request->user()?->id,
            (array) $request->input('payment', []),
        );

        return response()->json([
            'order' => (new OrderResource($result['order']))->resolve(),
            'payment' => $result['payment'],
        ]);
    }
}
