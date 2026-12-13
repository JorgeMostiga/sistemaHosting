<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\CheckoutRequest;
use App\Services\Cart;
use App\Services\OrderService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(Request $request, Cart $cart)
    {
        $lines = $cart->lines();

        if ($lines === []) {
            return redirect()->route('cart.index')
                ->with('error', 'Tu carrito está vacío. Agrega un plan o dominio antes de pagar.');
        }

        return view('checkout.index', [
            'lines' => $lines,
            'totals' => $cart->totals(),
            'user' => $request->user(),
            'methods' => config('catalog.payments.methods', []),
            'simulated' => config('catalog.payments.mode') === 'simulated',
        ]);
    }

    public function store(CheckoutRequest $request, Cart $cart, OrderService $orders)
    {
        $order = $orders->place($request->user(), $request->validated(), $cart);

        // Guardar los datos de facturación como defaults del perfil.
        $user = $request->user();
        $user->fill(array_filter([
            'phone' => $request->validated('billing_phone'),
            'document_number' => $request->validated('billing_document'),
            'address' => $request->validated('billing_address'),
            'city' => $request->validated('billing_city'),
            'country' => $request->validated('billing_country'),
        ], fn ($value) => $value !== null && $value !== ''))->save();

        $message = match ($order->status) {
            OrderStatus::Active => '¡Pedido '.$order->reference.' confirmado! Tus servicios ya están activos.',
            OrderStatus::Provisioning => '¡Pago registrado! Pedido '.$order->reference.': estamos aprovisionando tus servicios.',
            default => 'Pedido '.$order->reference.' registrado. Realiza el pago y repórtalo para activar tus servicios.',
        };

        return redirect()->route('account.orders.show', $order->reference)->with('success', $message);
    }
}
