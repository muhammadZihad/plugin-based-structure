<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Products;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string $description
 * @property int $price_cents
 * @property string $currency
 * @property int $stock
 */
final class Product extends Model
{
    protected $fillable = ['sku', 'name', 'description', 'price_cents', 'currency', 'stock'];

    protected $casts = [
        'price_cents' => 'int',
        'stock' => 'int',
    ];

    public function metas(): HasMany
    {
        return $this->hasMany(ProductMeta::class);
    }

    public function meta(string $key, mixed $default = null): mixed
    {
        $row = $this->metas()->where('meta_key', $key)->first();

        return $row?->meta_value ?? $default;
    }

    public function setMeta(string $key, string $value): void
    {
        $this->metas()->updateOrCreate(['meta_key' => $key], ['meta_value' => $value]);
    }
}
