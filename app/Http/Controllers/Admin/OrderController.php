<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ConfirmPaymentRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $status = OrderStatus::tryFrom((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));

        $orders = Order::query()
            ->with(['user', 'payments'])
            ->withCount('items')
            ->when($status, fn ($query) => $query->status($status))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('reference', 'like', '%'.$q.'%')
                    ->orWhere('billing_name', 'like', '%'.$q.'%')
                    ->orWhere('billing_email', 'like', '%'.$q.'%')
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function show(string $order)
    {
        $order = $this->findByReference($order, ['user', 'items.product', 'payments.confirmedBy', 'services.delivery']);

        return view('admin.orders.show', ['order' => $order]);
    }

    /** Confirma el pago manual (transferencia/Yape/Plin) y aprovisiona. */
    public function confirmPayment(ConfirmPaymentRequest $request, string $order, OrderService $orders)
    {
        $order = $this->findByReference($order, ['payments']);

        $payment = $order->payments->where('status', PaymentStatus::Pending)->sortByDesc('id')->first();

        if (! $order->isPending() || $payment === null) {
            return back()->with('error', 'Esta orden no tiene un pago pendiente por confirmar.');
        }

        if ($request->validated('notes') !== null) {
            $payment->update(['notes' => trim(($payment->notes ? $payment->notes.' · ' : '').$request->validated('notes'))]);
        }

        $orders->markPaid($order, $payment, $request->user());

        return redirect()->route('admin.orders.show', $order->reference)
            ->with('success', 'Pago de '.$order->reference.' confirmado. Servicios aprovisionados según su modo.');
    }

    public function cancel(string $order, OrderService $orders)
    {
        $order = $this->findByReference($order);
        $orders->cancel($order);

        return redirect()->route('admin.orders.show', $order->reference)
            ->with('success', 'Orden '.$order->reference.' cancelada (stock de dedicados devuelto si aplicaba).');
    }

    private function findByReference(string $reference, array $with = []): Order
    {
        return Order::where('reference', $reference)->with($with)->firstOrFail();
    }
}
