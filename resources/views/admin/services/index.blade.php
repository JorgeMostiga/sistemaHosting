@extends('layouts.admin')

@section('title', 'Servicios · Panel admin')
@section('page-title', 'Ventas · Servicios y aprovisionamiento')

@section('content')
<div data-page="admin-services">
    <div class="admin-filter-bar mb-3">
        <form method="GET" action="{{ route('admin.services.index') }}" class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="kind" class="form-select form-select-sm">
                    <option value="">Todos los tipos</option>
                    @foreach ($kinds as $k)<option value="{{ $k->value }}" @selected($kind === $k)>{{ $k->label() }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
                </select>
            </div>
            <div class="col-8 col-md-4">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Servicio, dominio o cliente…">
            </div>
            <div class="col-4 col-md-2 text-end">
                <button class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
            </div>
        </form>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Servicio</th><th>Cliente</th><th>Orden</th><th>Ciclo</th><th>Vence</th><th class="text-end">Precio</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($services as $service)
                            <tr>
                                <td>
                                    <i class="bi {{ $service->kind->icon() }} me-1 text-primary"></i>
                                    <span class="fw-semibold">{{ $service->name }}</span>
                                    <div class="small text-secondary">{{ $service->kind->label() }}</div>
                                </td>
                                <td class="small">{{ $service->user?->name }}<div class="text-secondary">{{ $service->user?->email }}</div></td>
                                <td class="small font-monospace">
                                    @if ($service->order)
                                        <a href="{{ route('admin.orders.show', $service->order->reference) }}">{{ $service->order->reference }}</a>
                                    @endif
                                </td>
                                <td class="small">{{ $service->kind === \App\Enums\ServiceKind::Domain ? $service->years.' año(s)' : ($service->cycle?->label() ?? '—') }}</td>
                                <td class="small">
                                    @if ($service->expires_at)
                                        {{ $service->expires_at->format('d/m/Y') }}
                                        @if ($service->isExpiringSoon(30) && $service->status === \App\Enums\ServiceStatus::Active)
                                            <span class="badge text-bg-warning">{{ $service->daysToExpire() }}d</span>
                                        @endif
                                    @else
                                        <span class="text-secondary">no vence</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold">@money($service->price)</td>
                                <td><span class="badge {{ $service->status->badge() }}">{{ $service->status->label() }}</span></td>
                                <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.services.show', $service) }}">Gestionar</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-secondary p-4">No hay servicios con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $services->links() }}</div>
</div>
@endsection
