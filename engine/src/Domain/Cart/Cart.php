<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Cart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $token
 * @property ?int $user_id
 */
final class Cart extends Model
{
    protected $fillable = ['token', 'user_id'];

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function totalCents(): int
    {
        return (int) $this->items->sum(fn (CartItem $i) => $i->unit_price_cents * $i->quantity);
    }
}
