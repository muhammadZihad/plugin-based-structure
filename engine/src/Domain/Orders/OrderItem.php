<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Orders;

use Illuminate\Database\Eloquent\Model;

final class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'sku', 'name', 'quantity', 'unit_price_cents'];

    protected $casts = ['quantity' => 'int', 'unit_price_cents' => 'int'];
}
