@extends('layouts.public')

@section('title', 'Mis órdenes · HostingStore')

@section('content')
<div class="container py-5" data-page="account-orders">
    <h1 class="h3 fw-bold mb-4">Mis órdenes</h1>
    @include('partials.account-nav')

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="{{ route('account.orders.index') }}" class="btn btn-sm {{ $status === null ? 'btn-primary' : 'btn-outline-primary' }}">Todas</a>
        @foreach (\App\Enums\OrderStatus::cases() as $option)
            <a href="{{ route('account.orders.index', ['status' => $option->value]) }}" class="btn btn-sm {{ $status === $option ? 'btn-primary' : 'btn-outline-primary' }}">{{ $option->label() }}</a>
        @endforeach
    </div>

    @if ($orders->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <i class="bi bi-receipt display-4 text-secondary"></i>
                <h2 class="h5 fw-bold mt-3">No hay órdenes{{ $status ? ' con este estado' : '' }}</h2>
                <p class="text-secondary">Cuando contrates un plan, dominio o sistema, tu orden aparecerá aquí.</p>
                <a href="{{ route('hosting.index') }}" class="btn btn-warning fw-semibold">Ver planes</a>
            </div>
        </div>
    @else
        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Orden</th>
                        <th>Fecha</th>
                        <th>Ítems</th>
                        <th class="text-end">Total</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td class="fw-bold font-monospace">{{ $order->reference }}</td>
                            <td class="small">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $order->items_count }}</td>
                            <td class="text-end fw-semibold">@money($order->total)</td>
                            <td><span class="badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('account.orders.show', $order->reference) }}">Ver detalle</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $orders->links() }}</div>
    @endif
</div>
@endsection
