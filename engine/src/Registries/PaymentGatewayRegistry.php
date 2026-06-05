<?php

declare(strict_types=1);

namespace Acme\Engine\Registries;

use Acme\Engine\Contracts\PaymentGatewayContract;
use RuntimeException;

final class PaymentGatewayRegistry
{
    /** @var array<string, class-string<PaymentGatewayContract>> */
    private array $gateways = [];

    public function register(string $key, string $class): void
    {
        $this->gateways[$key] = $class;
    }

    /** @return list<PaymentGatewayContract> */
    public function all(): array
    {
        return array_values(array_map(fn ($c) => app($c), $this->gateways));
    }

    public function get(string $key): PaymentGatewayContract
    {
        if (! isset($this->gateways[$key])) {
            throw new RuntimeException("Payment gateway [{$key}] not registered.");
        }

        return app($this->gateways[$key]);
    }

    public function has(string $key): bool
    {
        return isset($this->gateways[$key]);
    }

    /** @return list<string> */
    public function keys(): array
    {
        return array_keys($this->gateways);
    }
}
