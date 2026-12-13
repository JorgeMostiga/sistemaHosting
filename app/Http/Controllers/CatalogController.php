<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function hosting()
    {
        return view('catalog.hosting', [
            'products' => $this->productsOfType(ProductType::Hosting, ['hostingPlan']),
        ]);
    }

    public function vps()
    {
        return view('catalog.vps', [
            'products' => $this->productsOfType(ProductType::Vps, ['vpsPlan']),
        ]);
    }

    public function dedicated()
    {
        return view('catalog.dedicated', [
            'products' => $this->productsOfType(ProductType::Dedicated, ['dedicatedServer']),
        ]);
    }

    public function systems()
    {
        return view('catalog.systems', [
            'products' => $this->productsOfType(ProductType::Systems, ['softwareSystem']),
        ]);
    }

    public function webdev(Request $request)
    {
        $products = $this->productsOfType(ProductType::WebDev, ['webdevPackage']);

        // ?paquete={slug} preselecciona el paquete en el formulario de cotización.
        $selectedPackage = $products->firstWhere('slug', (string) $request->query('paquete', ''));

        return view('catalog.webdev', compact('products', 'selectedPackage'));
    }

    public function show(string $slug)
    {
        $product = Product::active()
            ->with([
                'prices', 'category', 'hostingPlan', 'vpsPlan', 'dedicatedServer',
                'webdevPackage', 'softwareSystem', 'versions',
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Product::active()
            ->ofType($product->type)
            ->whereKeyNot($product->id)
            ->ordered()
            ->with(['prices', 'category'])
            ->limit(3)
            ->get();

        return view('catalog.show', compact('product', 'related'));
    }

    /**
     * @param  array<int, string>  $relations
     * @return \Illuminate\Database\Eloquent\Collection<int, Product>
     */
    private function productsOfType(ProductType $type, array $relations = [])
    {
        return Product::active()
            ->ofType($type)
            ->ordered()
            ->with(array_merge(['prices', 'category'], $relations))
            ->get();
    }
}
