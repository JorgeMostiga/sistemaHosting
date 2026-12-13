@extends('layouts.admin')

@section('title', 'Entrega '.$delivery->license_key.' · Panel admin')
@section('page-title', 'Entrega · '.($delivery->product?->name ?? 'Sistema'))

@section('content')
<div data-page="admin-delivery-show">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">
            {{ $delivery->service?->user?->name }} ({{ $delivery->service?->user?->email }})
            @if ($delivery->service?->order)
                · orden <a href="{{ route('admin.orders.show', $delivery->service->order->reference) }}" class="font-monospace">{{ $delivery->service->order->reference }}</a>
            @endif
            @if ($delivery->service)
                · servicio <a href="{{ route('admin.services.show', $delivery->service) }}">{{ $delivery->service->name }}</a>
                <span class="badge {{ $delivery->service->status->badge() }}">{{ $delivery->service->status->label() }}</span>
            @endif
        </div>
        <span class="badge {{ $delivery->status->badge() }} fs-6">{{ $delivery->status->label() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-key me-1"></i>Licencia</div>
                <div class="card-body">
                    <div class="mb-2">
                        <code class="license-key">{{ $delivery->license_key }}</code>
                        <button class="btn btn-outline-secondary btn-sm ms-1" data-copy="{{ $delivery->license_key }}"><i class="bi bi-clipboard"></i></button>
                    </div>
                    <div class="small text-secondary">
                        {{ $delivery->licenses }} licencia(s) · {{ $delivery->delivery_method->label() }}<br>
                        {{ $delivery->product?->name }}
                        @if ($delivery->version) · v{{ $delivery->version->version }} @endif
                    </div>
                    @if ($delivery->delivered_at)
                        <div class="alert alert-success py-2 small mt-3 mb-0"><i class="bi bi-check-circle me-1"></i>Entregado el {{ $delivery->delivered_at->format('d/m/Y H:i') }}. El cliente ve la descarga/credenciales en «Mi cuenta → Sistemas».</div>
                    @endif
                </div>
            </div>

            @if ($delivery->access)
                <div class="card admin-card">
                    <div class="card-header"><i class="bi bi-shield-lock me-1"></i>Accesos actuales</div>
                    <div class="card-body small">
                        @foreach (['url' => 'URL', 'user' => 'Usuario', 'password' => 'Contraseña', 'notes' => 'Notas'] as $key => $label)
                            @if (!empty($delivery->access[$key]))
                                <div class="d-flex justify-content-between gap-2 border-bottom py-1">
                                    <span class="text-secondary">{{ $label }}</span>
                                    <span class="font-monospace text-break">{{ $delivery->access[$key] }}</span>
                                </div>
                            @endif
                        @endforeach
                        @if ($delivery->download_url)
                            <div class="d-flex justify-content-between gap-2 py-1"><span class="text-secondary">Descarga</span><a href="{{ $delivery->download_url }}" target="_blank" rel="noopener" class="text-break">{{ $delivery->download_url }}</a></div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-7">
            <div class="card admin-card">
                <div class="card-header"><i class="bi bi-box-seam me-1"></i>Completar / actualizar entrega</div>
                <div class="card-body">
                    <form action="{{ route('admin.deliveries.update', $delivery) }}" method="POST" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Versión a entregar</label>
                            <select name="system_version_id" class="form-select form-select-sm">
                                <option value="">— sin versión específica —</option>
                                @foreach ($delivery->product?->versions ?? [] as $version)
                                    <option value="{{ $version->id }}" @selected((int) old('system_version_id', $delivery->system_version_id) === $version->id)>
                                        v{{ $version->version }}{{ $version->is_current ? ' (vigente)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Estado de entrega *</label>
                            <select name="status" class="form-select form-select-sm">
                                @foreach ($statuses as $s)
                                    <option value="{{ $s->value }}" @selected(old('status', $delivery->status->value) === $s->value)>{{ $s->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">URL de descarga del instalador</label>
                            <input type="url" name="download_url" value="{{ old('download_url', $delivery->download_url) }}" class="form-control form-control-sm" maxlength="255" placeholder="https://…/sistema-v2.1.zip">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">URL de acceso (SaaS/demo)</label>
                            <input type="url" name="access_url" value="{{ old('access_url', $delivery->access['url'] ?? '') }}" class="form-control form-control-sm" maxlength="255">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Usuario</label>
                            <input type="text" name="access_user" value="{{ old('access_user', $delivery->access['user'] ?? '') }}" class="form-control form-control-sm" maxlength="120">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Contraseña</label>
                            <input type="text" name="access_password" value="{{ old('access_password', $delivery->access['password'] ?? '') }}" class="form-control form-control-sm" maxlength="120">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Notas de acceso (instalación, pasos…)</label>
                            <input type="text" name="access_notes" value="{{ old('access_notes', $delivery->access['notes'] ?? '') }}" class="form-control form-control-sm" maxlength="500">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Notas internas</label>
                            <textarea name="notes" rows="3" class="form-control form-control-sm" maxlength="3000">{{ old('notes', $delivery->notes) }}</textarea>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary fw-semibold"><i class="bi bi-check-lg me-1"></i>Guardar entrega</button>
                            <div class="admin-help mt-2">Al marcar «Entregado», si el servicio estaba en aprovisionamiento se activa automáticamente (y la orden se recalcula).</div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
