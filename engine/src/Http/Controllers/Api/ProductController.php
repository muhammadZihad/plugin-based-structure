<?php

declare(strict_types=1);

namespace Acme\Engine\Http\Controllers\Api;

use Acme\Engine\Domain\Products\Product;
use Acme\Engine\Http\Resources\ProductResource;
use Illuminate\Routing\Controller;

final class ProductController extends Controller
{
    public function index()
    {
        return ProductResource::collection(Product::orderBy('id')->get());
    }

    public function show(int $id)
    {
        return new ProductResource(Product::findOrFail($id));
    }
}
