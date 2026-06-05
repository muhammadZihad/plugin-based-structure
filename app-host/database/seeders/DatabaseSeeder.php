<?php

declare(strict_types=1);

namespace Database\Seeders;

use Acme\Engine\Domain\Products\Product;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            ['sku' => 'TSH-001', 'name' => 'Engine T-Shirt', 'description' => 'Soft cotton tee with the engine logo.', 'price_cents' => 2500, 'stock' => 50],
            ['sku' => 'MUG-001', 'name' => 'Architecture Mug', 'description' => '11oz ceramic mug. Holds modular coffee.', 'price_cents' => 1200, 'stock' => 100],
            ['sku' => 'BOK-001', 'name' => 'Modular Monolith — Field Guide', 'description' => 'Paperback, 240 pages.', 'price_cents' => 3500, 'stock' => 25],
            ['sku' => 'STK-001', 'name' => 'Sticker Pack', 'description' => 'Five vinyl stickers.', 'price_cents' => 500, 'stock' => 200],
        ];
        foreach ($samples as $s) {
            Product::updateOrCreate(['sku' => $s['sku']], $s);
        }
    }
}
