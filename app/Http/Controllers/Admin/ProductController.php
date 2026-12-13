<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BillingCycle;
use App\Enums\ProductType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $type = ProductType::tryFrom((string) $request->query('type', ''));
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $products = Product::query()
            ->with(['category', 'prices'])
            ->withCount('services')
            ->when($type, fn ($query) => $query->ofType($type))
            ->when($status !== '', fn ($query) => $query->where('is_active', $status === 'active'))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('name', 'like', '%'.$q.'%')->orWhere('slug', 'like', '%'.$q.'%')
            ))
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'types' => ProductType::cases(),
            'type' => $type,
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function create()
    {
        return view('admin.products.form', [
            'product' => null,
            'detail' => null,
            'categories' => Category::orderBy('type')->orderBy('sort_order')->get(),
            'types' => ProductType::cases(),
            'cycles' => BillingCycle::cases(),
        ]);
    }

    public function store(ProductRequest $request)
    {
        $data = $request->validated();

        $product = DB::transaction(function () use ($data) {
            $product = Product::create(Arr::except($data, ['detail']));
            $this->syncDetail($product, $data['detail'] ?? []);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Producto «'.$product->name.'» creado. Ahora agrega sus precios por ciclo.');
    }

    public function edit(Product $product)
    {
        $product->load(['category', 'prices', 'hostingPlan', 'vpsPlan', 'dedicatedServer', 'webdevPackage', 'softwareSystem', 'versions']);

        return view('admin.products.form', [
            'product' => $product,
            'detail' => $product->detail(),
            'categories' => Category::orderBy('type')->orderBy('sort_order')->get(),
            'types' => ProductType::cases(),
            'cycles' => BillingCycle::cases(),
        ]);
    }

    public function update(ProductRequest $request, Product $product)
    {
        $data = $request->validated();

        DB::transaction(function () use ($product, $data) {
            $product->update(Arr::except($data, ['detail']));
            $this->syncDetail($product, $data['detail'] ?? []);
        });

        return redirect()->route('admin.products.edit', $product)
            ->with('success', 'Producto actualizado.');
    }

    public function toggle(Product $product)
    {
        $product->update(['is_active' => ! $product->is_active]);

        return back()->with('success', '«'.$product->name.'» '.($product->is_active ? 'activado' : 'desactivado').'.');
    }

    public function destroy(Product $product)
    {
        if (OrderItem::where('product_id', $product->id)->exists() || Service::where('product_id', $product->id)->exists()) {
            return back()->with('error', '«'.$product->name.'» tiene órdenes o servicios contratados: desactívalo en lugar de eliminarlo.');
        }

        $name = $product->name;
        $product->delete(); // cascada: ficha 1:1, precios y versiones

        return redirect()->route('admin.products.index')->with('success', 'Producto «'.$name.'» eliminado.');
    }

    /** Crea/actualiza la ficha técnica 1:1 según el tipo. */
    private function syncDetail(Product $product, array $detail): void
    {
        if ($detail === []) {
            return;
        }

        $relation = match ($product->type) {
            ProductType::Hosting => $product->hostingPlan(),
            ProductType::Vps => $product->vpsPlan(),
            ProductType::Dedicated => $product->dedicatedServer(),
            ProductType::WebDev => $product->webdevPackage(),
            ProductType::Systems => $product->softwareSystem(),
            ProductType::Domains => null,
        };

        $relation?->updateOrCreate(['product_id' => $product->id], $detail);

        // Sistemas: la versión declarada se registra en el historial y queda vigente.
        if ($product->type === ProductType::Systems && ! empty($detail['current_version'])) {
            $version = $product->versions()->firstOrCreate(
                ['version' => $detail['current_version']],
                ['released_at' => now()->toDateString()],
            );
            $version->update(['is_current' => true]);
            $product->versions()->whereKeyNot($version->id)->update(['is_current' => false]);
        }
    }
}
