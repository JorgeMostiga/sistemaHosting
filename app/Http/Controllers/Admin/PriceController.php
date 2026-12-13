<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductPriceRequest;
use App\Models\Product;
use App\Models\ProductPrice;

class PriceController extends Controller
{
    public function store(ProductPriceRequest $request, Product $product)
    {
        $product->prices()->create($request->validated());

        return redirect()->route('admin.products.edit', $product)->with('success', 'Precio agregado.');
    }

    public function update(ProductPriceRequest $request, Product $product, ProductPrice $price)
    {
        abort_unless($price->product_id === $product->id, 404);

        $price->update($request->validated());

        return redirect()->route('admin.products.edit', $product)->with('success', 'Precio actualizado.');
    }

    public function destroy(Product $product, ProductPrice $price)
    {
        abort_unless($price->product_id === $product->id, 404);

        $price->delete();

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Precio '.$price->cycle->label().' eliminado. Las órdenes anteriores conservan su snapshot.');
    }
}
