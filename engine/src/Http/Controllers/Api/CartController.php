<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Controllers\Api;

use Acme\Engine\Domain\Cart\Cart;
use Acme\Engine\Domain\Cart\CartService;
use Acme\Engine\Http\Requests\AddCartItemRequest;
use Acme\Engine\Http\Resources\CartResource;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class CartController extends Controller
{
    public function __construct(private readonly CartService $service) {}

    public function show(Request $request)
    {
        $cart = $this->service->findOrCreate($request->query('token'), $request->user()?->id);

        return new CartResource($cart->load('items.product'));
    }

    public function addItem(AddCartItemRequest $request)
    {
        $cart = $this->service->findOrCreate($request->input('cart_token'), $request->user()?->id);
        $this->service->addItem($cart, (int) $request->input('product_id'), (int) $request->input('quantity'));

        return new CartResource($cart->fresh('items.product'));
    }

    public function removeItem(Request $request, int $itemId)
    {
        $cart = Cart::where('token', $request->input('cart_token'))->firstOrFail();
        $this->service->removeItem($cart, $itemId);

        return new CartResource($cart->fresh('items.product'));
    }
}
