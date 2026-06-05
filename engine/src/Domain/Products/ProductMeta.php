<?php

declare(strict_types=1);

namespace Acme\Engine\Domain\Products;

use Illuminate\Database\Eloquent\Model;

final class ProductMeta extends Model
{
    protected $fillable = ['product_id', 'meta_key', 'meta_value'];
}
