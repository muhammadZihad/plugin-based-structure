<?php

declare(strict_types=1);

namespace Acme\Engine\Payments;

use Acme\Engine\Contracts\PaymentGatewayContract;
use Acme\Engine\Domain\Orders\Order;
use Illuminate\Support\Str;

final class CashOnDeliveryGateway implements PaymentGatewayContract
{
    public function key(): string
    {
        return 'cod';
    }

    public function label(): string
    {
        return 'Cash on Delivery';
    }

    public function authorize(Order $order, array $payload): array
    {
        // COD is "authorized" instantly — payment occurs offline.
        return [
            'status' => 'authorized',
            'reference' => 'cod_'.Str::random(12),
            'client_payload' => [],
        ];
    }
}
