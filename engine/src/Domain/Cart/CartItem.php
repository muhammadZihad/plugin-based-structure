<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Cart;

use Acme\Engine\Domain\Products\Product;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $cart_id
 * @property int $product_id
 * @property int $quantity
 * @property int $unit_price_cents
 */
final class CartItem extends Model
{
    protected $fillable = ['cart_id', 'product_id', 'quantity', 'unit_price_cents'];

    protected $casts = ['quantity' => 'int', 'unit_price_cents' => 'int'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
