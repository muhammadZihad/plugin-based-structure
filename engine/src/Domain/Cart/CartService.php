<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Cart;

use Acme\Engine\Domain\Products\Product;
use Illuminate\Support\Str;
use RuntimeException;

final class CartService
{
    public function findOrCreate(?string $token, ?int $userId): Cart
    {
        if ($token) {
            $cart = Cart::where('token', $token)->first();
            if ($cart) {
                return $cart;
            }
        }

        return Cart::create([
            'token' => (string) Str::uuid(),
            'user_id' => $userId,
        ]);
    }

    public function addItem(Cart $cart, int $productId, int $quantity): CartItem
    {
        $product = Product::findOrFail($productId);
        if ($product->stock < $quantity) {
            throw new RuntimeException("Insufficient stock for product {$product->sku}.");
        }

        $existing = $cart->items()->where('product_id', $productId)->first();
        if ($existing) {
            $existing->quantity += $quantity;
            $existing->save();

            return $existing;
        }

        return $cart->items()->create([
            'product_id' => $productId,
            'quantity' => $quantity,
            'unit_price_cents' => $product->price_cents,
        ]);
    }

    public function removeItem(Cart $cart, int $itemId): void
    {
        $cart->items()->whereKey($itemId)->delete();
    }
}
