<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Controllers\Api;

use Acme\Engine\Domain\Orders\Order;
use Acme\Engine\Http\Resources\OrderResource;
use Illuminate\Routing\Controller;

final class OrderController extends Controller
{
    public function show(int $id)
    {
        return new OrderResource(Order::with('items')->findOrFail($id));
    }
}
