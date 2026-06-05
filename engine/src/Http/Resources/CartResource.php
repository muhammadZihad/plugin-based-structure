<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \Acme\Engine\Domain\Cart\Cart */
final class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'token' => $this->token,
            'items' => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'name' => $i->product?->name,
                'quantity' => $i->quantity,
                'unit_price_cents' => $i->unit_price_cents,
                'line_total_cents' => $i->unit_price_cents * $i->quantity,
            ]),
            'total_cents' => $this->totalCents(),
        ];
    }
}
