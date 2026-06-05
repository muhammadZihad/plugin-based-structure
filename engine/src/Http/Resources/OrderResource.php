<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \Acme\Engine\Domain\Orders\Order */
final class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'total_cents' => $this->total_cents,
            'currency' => $this->currency,
            'payment_gateway' => $this->payment_gateway,
            'payment_reference' => $this->payment_reference,
            'items' => $this->items->map(fn ($i) => [
                'sku' => $i->sku,
                'name' => $i->name,
                'quantity' => $i->quantity,
                'unit_price_cents' => $i->unit_price_cents,
            ]),
        ];
    }
}
