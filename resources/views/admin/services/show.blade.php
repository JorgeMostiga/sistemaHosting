@extends('layouts.admin')

@section('title', $service->name.' · Servicios · Panel admin')
@section('page-title', 'Servicio · '.$service->name)

@section('content')
<div data-page="admin-service-show">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">
            <i class="bi {{ $service->kind->icon() }} me-1"></i>{{ $service->kind->label() }} ·
            {{ $service->user?->name }} ({{ $service->user?->email }})
            @if ($service->order)
                · orden <a href="{{ route('admin.orders.show', $service->order->reference) }}" class="font-monospace">{{ $service->order->reference }}</a>
            @endif
        </div>
        <span class="badge {{ $service->status->badge() }} fs-6">{{ $service->status->label() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-info-circle me-1"></i>Detalle del servicio</div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-6"><span class="text-secondary d-block">Producto</span>
                            @if ($service->product)
                                <a href="{{ route('admin.products.edit', $service->product) }}">{{ $service->product->name }}</a>
                            @else {{ $service->name }} @endif
                        </div>
                        <div class="col-6"><span class="text-secondary d-block">Dominio</span>{{ $service->domain_name ?? '—' }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Ciclo</span>{{ $service->kind === \App\Enums\ServiceKind::Domain ? $service->years.' año(s)' : ($service->cycle?->label() ?? 'Pago único') }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Cantidad</span>{{ $service->qty }}{{ $service->kind === \App\Enums\ServiceKind::System ? ' licencia(s)' : '' }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Precio</span>@money($service->price){{ $service->cycle?->suffix() }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Renovación</span>{{ $service->renewal_price !== null ? \App\Support\Format::money($service->renewal_price) : '—' }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Inicio</span>{{ $service->starts_at?->format('d/m/Y') ?? 'pendiente' }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Vencimiento</span>
                            {{ $service->expires_at?->format('d/m/Y') ?? 'no vence' }}
                            @if ($service->expires_at)<span class="text-secondary">({{ $service->daysToExpire() }} días)</span>@endif
                        </div>
                        <div class="col-6"><span class="text-secondary d-block">Auto-renovación</span>{{ \App\Support\Format::yesNo($service->auto_renew) }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Aprovisionamiento</span>{{ ($service->meta['provisioning_mode'] ?? 'manual') === 'auto' ? 'Automático' : 'Manual' }}</div>
                        @if (!empty($service->meta['status_note']))
                            <div class="col-12"><span class="text-secondary d-block">Nota del equipo</span>{{ $service->meta['status_note'] }}</div>
                        @endif
                    </div>
                </div>
            </div>

            @if ($service->delivery)
                <div class="card admin-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-key me-1"></i>Entrega del sistema</span>
                        <span class="badge {{ $service->delivery->status->badge() }}">{{ $service->delivery->status->label() }}</span>
                    </div>
                    <div class="card-body small">
                        <div class="mb-2">Licencia: <code class="license-key">{{ $service->delivery->license_key }}</code>
                            <button class="btn btn-outline-secondary btn-sm ms-1" data-copy="{{ $service->delivery->license_key }}"><i class="bi bi-clipboard"></i></button>
                        </div>
                        <div class="text-secondary mb-2">{{ $service->delivery->licenses }} licencia(s) · {{ $service->delivery->delivery_method->label() }}{{ $service->delivery->version ? ' · v'.$service->delivery->version->version : '' }}</div>
                        <a href="{{ route('admin.deliveries.show', $service->delivery) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Gestionar entrega</a>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-toggles me-1"></i>Cambiar estado</div>
                <div class="card-body">
                    @if ($service->status === \App\Enums\ServiceStatus::Cancelled)
                        <p class="small text-secondary mb-0">Este servicio está cancelado (estado final). El cliente debe contratar una nueva orden.</p>
                    @else
                        <form action="{{ route('admin.services.status', $service) }}" method="POST" data-confirm="¿Cambiar el estado del servicio?">
                            @csrf
                            <label class="form-label small fw-semibold">Nuevo estado *</label>
                            <select name="status" class="form-select form-select-sm mb-2" required>
                                @foreach ($statuses as $s)
                                    <option value="{{ $s->value }}" @selected($service->status === $s)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="note" class="form-control form-control-sm mb-2" placeholder="Nota interna (opcional)" maxlength="500">
                            <button class="btn btn-primary btn-sm w-100 fw-semibold"><i class="bi bi-check-lg me-1"></i>Aplicar estado</button>
                            <div class="admin-help mt-2">Al activar se completan inicio/vencimiento si faltan. Al cancelar un dedicado se libera su stock. El estado de la orden se recalcula solo.</div>
                        </form>
                    @endif
                </div>
            </div>

            @if ($service->kind === \App\Enums\ServiceKind::Domain || $service->cycle?->isRecurring())
                <div class="card admin-card">
                    <div class="card-header"><i class="bi bi-arrow-repeat me-1"></i>Renovar manualmente</div>
                    <div class="card-body">
                        <form action="{{ route('admin.services.renew', $service) }}" method="POST" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-7">
                                <label class="form-label small fw-semibold">Períodos</label>
                                <select name="periods" class="form-select form-select-sm">
                                    @foreach (range(1, 10) as $n)
                                        <option value="{{ $n }}">{{ $n }} {{ $service->kind === \App\Enums\ServiceKind::Domain ? 'año(s) contratado(s)' : 'ciclo(s)' }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <button class="btn btn-success btn-sm w-100 fw-semibold"><i class="bi bi-plus-circle me-1"></i>Renovar</button>
                            </div>
                        </form>
                        <div class="admin-help mt-2">Extiende desde max(hoy, vencimiento actual) y reactiva el servicio. Útil tras recibir una renovación por transferencia.</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
