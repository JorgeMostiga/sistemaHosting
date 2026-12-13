<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\Review;
use App\Models\Tld;

class HomeController extends Controller
{
    public function __invoke()
    {
        $relations = ['prices', 'category', 'hostingPlan', 'vpsPlan', 'dedicatedServer', 'webdevPackage', 'softwareSystem'];

        $byType = fn (ProductType $type) => Product::active()->ofType($type)->ordered()->with($relations)->get();

        return view('home', [
            'hosting' => $byType(ProductType::Hosting),
            'vps' => $byType(ProductType::Vps),
            'dedicated' => $byType(ProductType::Dedicated),
            'webdev' => $byType(ProductType::WebDev),
            'systems' => $byType(ProductType::Systems),
            'tlds' => Tld::active()->ordered()->get(),
            // Máximo 8 reseñas en portada: destacadas primero, luego las más recientes.
            'reviews' => Review::approved()->with(['user', 'product'])
                ->orderByDesc('is_featured')->orderByDesc('created_at')->limit(8)->get(),
            'reviewStats' => Review::summary(),
        ]);
    }
}
