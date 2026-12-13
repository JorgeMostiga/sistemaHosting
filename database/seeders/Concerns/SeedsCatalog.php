<?php

namespace Database\Seeders\Concerns;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductPrice;

trait SeedsCatalog
{
    protected function category(string $slug): Category
    {
        return Category::where('slug', $slug)->firstOrFail();
    }

    protected function upsertProduct(string $slug, array $attributes): Product
    {
        return Product::updateOrCreate(['slug' => $slug], $attributes);
    }

    protected function upsertPrice(
        Product $product,
        string $cycle,
        float $price,
        ?float $renewal = null,
        float $setupFee = 0.0,
    ): ProductPrice {
        return ProductPrice::updateOrCreate(
            [
                'product_id' => $product->id,
                'cycle' => $cycle,
                'currency' => config('catalog.currency', 'PEN'),
            ],
            [
                'price' => $price,
                'renewal_price' => $renewal,
                'setup_fee' => $setupFee,
                'is_active' => true,
            ],
        );
    }
}
