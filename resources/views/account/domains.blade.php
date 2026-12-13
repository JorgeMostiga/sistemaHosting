@extends('layouts.public')

@section('title', 'Mis dominios · HostingStore')

@section('content')
<div class="container py-5" data-page="account-domains">
    <h1 class="h3 fw-bold mb-4">Mis dominios</h1>
    @include('partials.account-nav')

    @if ($services->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <i class="bi bi-globe2 display-4 text-secondary"></i>
                <h2 class="h5 fw-bold mt-3">Aún no tienes dominios</h2>
                <p class="text-secondary">Busca el nombre perfecto para tu negocio.</p>
                <a href="{{ route('domains.index') }}" class="btn btn-warning fw-semibold"><i class="bi bi-search me-1"></i>Buscar dominio</a>
            </div>
        </div>
    @else
        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Dominio</th>
                        <th>Operación</th>
                        <th>Estado</th>
                        <th>Vence</th>
                        <th class="text-end">Renovación</th>
                        <th>Orden</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($services as $service)
                        <tr>
                            <td class="fw-bold font-monospace">{{ $service->domain_name }}</td>
                            <td class="small">{{ \App\Enums\DomainAction::tryFrom($service->meta['action'] ?? 'register')?->label() ?? 'Registro' }} · {{ $service->years }} {{ $service->years === 1 ? 'año' : 'años' }}</td>
                            <td><span class="badge {{ $service->status->badge() }}">{{ $service->status->label() }}</span></td>
                            <td class="small">
                                @if ($service->expires_at)
                                    <span class="{{ $service->isExpiringSoon() ? 'text-danger fw-semibold' : '' }}">{{ $service->expires_at->format('d/m/Y') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end fw-semibold">@money($service->renewal_price ?? $service->price)<small class="text-secondary">/año</small></td>
                            <td class="small">
                                @if ($service->order)
                                    <a href="{{ route('account.orders.show', $service->order->reference) }}" class="font-monospace">{{ $service->order->reference }}</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-secondary mt-3"><i class="bi bi-info-circle me-1"></i>Las renovaciones se gestionan desde tu orden o con soporte. Los DNS se configuran cuando el dominio queda activo.</p>
    @endif
</div>
@endsection
