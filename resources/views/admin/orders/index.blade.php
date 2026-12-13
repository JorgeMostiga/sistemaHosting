@extends('layouts.admin')

@section('title', 'Órdenes · Panel admin')
@section('page-title', 'Ventas · Órdenes')

@section('content')
<div data-page="admin-orders">
    <div class="admin-filter-bar mb-3">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-5">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Referencia, cliente o correo…">
            </div>
            <div class="col-12 col-md-4 text-end">
                <button class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary btn-sm">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Orden</th><th>Cliente</th><th>Fecha</th><th class="text-center">Ítems</th><th class="text-end">Total</th><th>Pago</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            @php $payment = $order->latestPayment(); @endphp
                            <tr>
                                <td class="fw-bold font-monospace">{{ $order->reference }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $order->user?->name ?? $order->billing_name }}</div>
                                    <div class="text-secondary">{{ $order->billing_email }}</div>
                                </td>
                                <td class="small">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td class="text-center">{{ $order->items_count }}</td>
                                <td class="text-end fw-semibold">@money($order->total)</td>
                                <td>
                                    @if ($payment)
                                        <span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span>
                                        @if ($payment->reference)<div class="small text-secondary font-monospace">{{ $payment->reference }}</div>@endif
                                    @endif
                                </td>
                                <td><span class="badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                                <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.orders.show', $order->reference) }}">Gestionar</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-secondary p-4">No hay órdenes con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $orders->links() }}</div>
</div>
@endsection
