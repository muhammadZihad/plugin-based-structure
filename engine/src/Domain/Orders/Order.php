<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Orders;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property ?int $user_id
 * @property string $status
 * @property int $total_cents
 * @property string $currency
 * @property string $payment_gateway
 * @property ?string $payment_reference
 */
final class Order extends Model
{
    protected $fillable = [
        'user_id', 'status', 'total_cents', 'currency', 'payment_gateway', 'payment_reference',
    ];

    protected $casts = ['total_cents' => 'int'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
