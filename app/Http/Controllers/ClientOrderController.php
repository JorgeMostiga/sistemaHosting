<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\ReportPaymentRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class ClientOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom((string) $request->query('status', ''));

        $orders = $request->user()->orders()
            ->withCount('items')
            ->when($status, fn ($query) => $query->status($status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('account.orders.index', ['orders' => $orders, 'status' => $status]);
    }

    public function show(Request $request, string $order)
    {
        $order = $this->findOwn($request, $order, [
            'items.product', 'payments', 'services.delivery',
        ]);

        return view('account.orders.show', [
            'order' => $order,
            'methods' => config('catalog.payments.methods', []),
            'simulated' => config('catalog.payments.mode') === 'simulated',
        ]);
    }

    public function cancel(Request $request, string $order, OrderService $orders)
    {
        $order = $this->findOwn($request, $order);
        $orders->cancel($order);

        return redirect()->route('account.orders.show', $order->reference)
            ->with('success', 'Orden '.$order->reference.' cancelada.');
    }

    public function reportPayment(ReportPaymentRequest $request, string $order, OrderService $orders)
    {
        $order = $this->findOwn($request, $order);
        $orders->reportPayment(
            $order,
            (string) $request->validated('reference'),
            $request->validated('notes'),
        );

        return redirect()->route('account.orders.show', $order->reference)
            ->with('success', '¡Pago reportado! Verificaremos tu operación y activaremos tus servicios (máx. 24 h hábiles).');
    }

    /** Solo órdenes del propio cliente (las de otros devuelven 404). */
    private function findOwn(Request $request, string $reference, array $with = []): Order
    {
        return $request->user()->orders()
            ->where('reference', $reference)
            ->with($with)
            ->firstOrFail();
    }
}
