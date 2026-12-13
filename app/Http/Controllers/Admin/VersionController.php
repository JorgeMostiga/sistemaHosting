<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SystemVersionRequest;
use App\Models\Product;
use App\Models\SystemDelivery;
use App\Models\SystemVersion;
use Illuminate\Support\Facades\DB;

class VersionController extends Controller
{
    public function store(SystemVersionRequest $request, Product $product)
    {
        abort_unless($product->type === ProductType::Systems, 404);

        DB::transaction(function () use ($request, $product) {
            $version = $product->versions()->create($request->validated());

            if ($version->is_current) {
                $this->makeCurrent($product, $version);
            }
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Versión registrada.');
    }

    public function setCurrent(Product $product, SystemVersion $version)
    {
        abort_unless($product->type === ProductType::Systems && $version->product_id === $product->id, 404);

        DB::transaction(fn () => $this->makeCurrent($product, $version));

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Versión '.$version->version.' marcada como vigente.');
    }

    public function destroy(Product $product, SystemVersion $version)
    {
        abort_unless($version->product_id === $product->id, 404);

        if (SystemDelivery::where('system_version_id', $version->id)->exists()) {
            return back()->with('error', 'La versión '.$version->version.' tiene entregas asociadas: no se puede eliminar.');
        }

        DB::transaction(function () use ($product, $version) {
            $wasCurrent = $version->is_current;
            $version->delete();

            if ($wasCurrent) {
                $latest = $product->versions()->orderByDesc('released_at')->first();
                $latest?->update(['is_current' => true]);
                $product->softwareSystem?->update(['current_version' => $latest?->version]);
            }
        });

        return redirect()->route('admin.products.edit', $product)->with('success', 'Versión eliminada.');
    }

    private function makeCurrent(Product $product, SystemVersion $version): void
    {
        $product->versions()->whereKeyNot($version->id)->update(['is_current' => false]);
        $version->update(['is_current' => true]);
        $product->softwareSystem?->update(['current_version' => $version->version]);
    }
}
