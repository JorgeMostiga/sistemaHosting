@extends('layouts.public')

@section('title', 'Mi cuenta · HostingStore')

@section('content')
<div class="container py-5" data-page="account-dashboard">
    <div class="d-flex align-items-center gap-3 mb-4">
        <x-avatar :user="auth()->user()" :size="64" />
        <div>
            <h1 class="h3 fw-bold mb-1">Hola, {{ auth()->user()->name }} 👋</h1>
            <p class="text-secondary mb-0">Este es el resumen de tu cuenta en HostingStore.</p>
        </div>
    </div>

    @include('partials.account-nav')

    <div class="row g-3 mb-4">
        @php
            $cards = [
                ['route' => 'account.services', 'icon' => 'bi-hdd-stack', 'value' => $counts['infrastructure'], 'label' => 'Servicios activos', 'color' => 'primary'],
                ['route' => 'account.domains', 'icon' => 'bi-globe2', 'value' => $counts['domains'], 'label' => 'Dominios', 'color' => 'success'],
                ['route' => 'account.systems', 'icon' => 'bi-box-seam', 'value' => $counts['systems'], 'label' => 'Sistemas', 'color' => 'info'],
                ['route' => 'account.projects', 'icon' => 'bi-code-slash', 'value' => $counts['projects'], 'label' => 'Proyectos web', 'color' => 'warning'],
                ['route' => 'account.orders.index', 'icon' => 'bi-hourglass-split', 'value' => $counts['pending_orders'], 'label' => 'Órdenes por pagar', 'color' => 'danger'],
            ];
        @endphp
        @foreach ($cards as $card)
            <div class="col-6 col-md-4 col-lg">
                <a href="{{ route($card['route']) }}" class="card border-0 shadow-sm text-decoration-none h-100 hs-stat">
                    <div class="card-body p-3 text-center">
                        <i class="bi {{ $card['icon'] }} fs-3 text-{{ $card['color'] }}"></i>
                        <div class="fs-3 fw-bold">{{ $card['value'] }}</div>
                        <div class="small text-secondary">{{ $card['label'] }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    @if ($expiring->isNotEmpty())
        <div class="alert alert-warning">
            <h2 class="h6 fw-bold"><i class="bi bi-alarm me-1"></i>Próximos vencimientos (30 días)</h2>
            <ul class="mb-0 small">
                @foreach ($expiring as $service)
                    <li>
                        <strong>{{ $service->name }}</strong> vence el {{ $service->expires_at->format('d/m/Y') }}
                        ({{ $service->daysToExpire() }} días) · renueva a @money($service->renewal_price ?? $service->price){{ $service->kind === \App\Enums\ServiceKind::Domain ? '/año' : $service->cycle?->suffix() }}
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">Últimas órdenes</h2>
                        <a href="{{ route('account.orders.index') }}" class="small">Ver todas</a>
                    </div>
                    @if ($recentOrders->isEmpty())
                        <p class="text-secondary mb-0">Aún no tienes órdenes. <a href="{{ route('hosting.index') }}">Contrata tu primer plan</a> o <a href="{{ route('domains.index') }}">registra un dominio</a>.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr><th>Orden</th><th>Fecha</th><th>Ítems</th><th class="text-end">Total</th><th>Estado</th><th></th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td class="fw-bold font-monospace">{{ $order->reference }}</td>
                                            <td class="small">{{ $order->created_at->format('d/m/Y') }}</td>
                                            <td>{{ $order->items_count }}</td>
                                            <td class="text-end fw-semibold">@money($order->total)</td>
                                            <td><span class="badge {{ $order->status->badge() }}">{{ $order->status->label() }}</span></td>
                                            <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('account.orders.show', $order->reference) }}">Ver</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Accesos rápidos</h2>
                    <div class="d-grid gap-2">
                        <a href="{{ route('domains.index') }}" class="btn btn-outline-primary"><i class="bi bi-search me-1"></i>Buscar un dominio</a>
                        <a href="{{ route('hosting.index') }}" class="btn btn-outline-primary"><i class="bi bi-hdd-stack me-1"></i>Planes de hosting</a>
                        <a href="{{ route('systems.index') }}" class="btn btn-outline-primary"><i class="bi bi-box-seam me-1"></i>Sistemas listos</a>
                        <a href="{{ route('webdev.index') }}#cotizacion" class="btn btn-warning fw-semibold"><i class="bi bi-code-slash me-1"></i>Cotizar proyecto web</a>
                        <a href="{{ route('reviews.index') }}#escribir" class="btn btn-outline-primary"><i class="bi bi-star me-1"></i>Dejar una reseña</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
