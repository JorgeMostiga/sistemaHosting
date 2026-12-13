<?php

namespace App\Http\Controllers;

use App\Enums\BillingCycle;
use App\Enums\DomainAction;
use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\UpdateCartItemRequest;
use App\Models\Product;
use App\Models\Tld;
use App\Services\Cart;
use Illuminate\Http\Request;
use InvalidArgumentException;

class CartController extends Controller
{
    public function index(Cart $cart)
    {
        return view('cart.index', [
            'lines' => $cart->lines(),
            'totals' => $cart->totals(),
        ]);
    }

    public function add(AddToCartRequest $request, Cart $cart)
    {
        try {
            if ($request->validated('kind') === 'product') {
                $product = Product::active()->with('prices')->findOrFail((int) $request->validated('product_id'));
                $cycle = BillingCycle::from((string) $request->validated('cycle'));
                $cart->addProduct($product, $cycle, (int) ($request->validated('qty') ?? 1));
                $name = $product->name;
            } else {
                $tld = Tld::active()->where('tld', (string) $request->validated('tld'))->firstOrFail();
                $action = DomainAction::tryFrom((string) ($request->validated('action') ?? 'register')) ?? DomainAction::Register;
                $label = (string) $request->validated('label');
                $cart->addDomain($label, $tld, $action, (int) ($request->validated('years') ?? 1));
                $name = $label.'.'.$tld->tld;
            }
        } catch (InvalidArgumentException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, $name.' se agregó al carrito.');
    }

    public function update(UpdateCartItemRequest $request, Cart $cart)
    {
        $cycleValue = $request->validated('cycle');
        $years = $request->validated('years');
        $qty = $request->validated('qty');

        try {
            $ok = $cart->update(
                (string) $request->validated('key'),
                $cycleValue !== null ? BillingCycle::from((string) $cycleValue) : null,
                $years !== null ? (int) $years : null,
                $qty !== null ? (int) $qty : null,
            );
        } catch (InvalidArgumentException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond(
            $request,
            $ok,
            $ok ? 'Carrito actualizado.' : 'Ese ítem ya no está en el carrito.',
            $ok ? 200 : 404,
        );
    }

    public function remove(Request $request, Cart $cart)
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120'],
        ]);

        $cart->remove((string) $data['key']);

        return $this->respond($request, true, 'Ítem eliminado del carrito.');
    }

    public function clear(Request $request, Cart $cart)
    {
        $cart->clear();

        return $this->respond($request, true, 'Carrito vaciado.');
    }

    private function respond(Request $request, bool $ok, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            $cart = app(Cart::class);

            return response()->json([
                'ok' => $ok,
                'message' => $message,
                'count' => $cart->rawCount(),
                'totals' => $cart->totals(),
            ], $status);
        }

        return redirect()->back()->with($ok ? 'success' : 'error', $message);
    }
}
