@extends('layouts.admin')

@section('title', 'Dashboard · Panel admin')
@section('page-title', 'Dashboard')

@section('content')
<div data-page="admin-dashboard">
    <div class="row g-3 mb-4">
        @php
            $cards = [
                ['route' => 'admin.orders.index', 'icon' => 'bi-cash-coin', 'value' => \App\Support\Format::money($stats['revenue_month']), 'label' => 'Ingresos del mes', 'color' => 'success'],
                ['route' => 'admin.orders.index', 'query' => ['status' => 'pending'], 'icon' => 'bi-hourglass-split', 'value' => $stats['pending_orders'], 'label' => 'Órdenes por pagar', 'color' => 'danger'],
                ['route' => 'admin.services.index', 'query' => ['status' => 'active'], 'icon' => 'bi-hdd-stack', 'value' => $stats['active_services'], 'label' => 'Servicios activos', 'color' => 'primary'],
                ['route' => 'admin.services.index', 'query' => ['status' => 'provisioning'], 'icon' => 'bi-gear-wide-connected', 'value' => $stats['provisioning_services'], 'label' => 'En aprovisionamiento', 'color' => 'warning'],
                ['route' => 'admin.webdev.index', 'query' => ['status' => 'new'], 'icon' => 'bi-code-slash', 'value' => $stats['new_requests'], 'label' => 'Solicitudes web nuevas', 'color' => 'info'],
                ['route' => 'admin.deliveries.index', 'query' => ['status' => 'pending'], 'icon' => 'bi-key', 'value' => $stats['pending_deliveries'], 'label' => 'Entregas pendientes', 'color' => 'secondary'],
                ['route' => 'admin.reviews.index', 'query' => ['status' => 'pending'], 'icon' => 'bi-star', 'value' => $stats['pending_reviews'], 'label' => 'Reseñas por moderar', 'color' => 'warning'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="col-6 col-md-4 col-xl-3">
                <a href="{{ route($card['route'], $card['query'] ?? []) }}" class="card admin-card admin-stat text-decoration-none h-100">
                    <div class="card-body p-3">
                        <i class="bi {{ $card['icon'] }} fs-4 text-{{ $card['color'] }}"></i>
                        <div class="value mt-1">{{ $card['value'] }}</div>
                        <div class="small text-secondary">{{ $card['label'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card admin-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-receipt me-1"></i>Últimas órdenes</span>
                    <a href="{{ route('admin.orders.index') }}" class="small">Ver todas</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr><th>Orden</th><th>Cliente</th><th>Fecha</th><th class="text-end">Total</th><th>Estado</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse ($recentOrders as $order)
                                    <tr>
                                        <td class="fw-bold font-monospace">{{ $order->reference }}</td>
                                        <td class="small">{{ $order->user?->name ?? $order->billing_name }}</td>
                                        <td class="small">{{ $order->created_at->format('d/m/Y') }}</td>
                                        <td class="text-end fw-semibold">@money($order->total)</td>
                                        <td><span class="badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.orders.show', $order->reference) }}">Gestionar</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-secondary p-4">Todavía no hay órdenes.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-alarm me-1"></i>Vencimientos (30 días)</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($expiring as $service)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.services.show', $service) }}" class="fw-semibold text-decoration-none d-block text-truncate">{{ $service->name }}</a>
                                    <div class="small text-secondary">{{ $service->user?->name }} · {{ $service->expires_at->format('d/m/Y') }} ({{ $service->daysToExpire() }} días)</div>
                                </div>
                                <span class="badge text-bg-warning">{{ $service->daysToExpire() }}d</span>
                            </li>
                        @empty
                            <li class="list-group-item text-secondary small">Sin vencimientos próximos.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="card admin-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-code-slash me-1"></i>Solicitudes web recientes</span>
                    <a href="{{ route('admin.webdev.index') }}" class="small">Ver todas</a>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($latestRequests as $webdev)
                            <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.webdev.show', $webdev) }}" class="fw-semibold text-decoration-none font-monospace">{{ $webdev->reference() }}</a>
                                    <div class="small text-secondary text-truncate">{{ $webdev->name }} · {{ $webdev->project_type }}</div>
                                </div>
                                <span class="badge {{ $webdev->status->badge() }}">{{ $webdev->status->label() }}</span>
                            </li>
                        @empty
                            <li class="list-group-item text-secondary small">Sin solicitudes todavía.</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
