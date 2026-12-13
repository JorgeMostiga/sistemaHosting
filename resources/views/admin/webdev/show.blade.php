@extends('layouts.admin')

@section('title', $webdev->reference().' · Solicitudes web · Panel admin')
@section('page-title', 'Solicitud '.$webdev->reference())

@section('content')
<div data-page="admin-webdev-show">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">
            {{ $webdev->created_at->format('d/m/Y H:i') }}
            @if ($webdev->order)
                · orden <a href="{{ route('admin.orders.show', $webdev->order->reference) }}" class="font-monospace">{{ $webdev->order->reference }}</a>
            @endif
            @if ($webdev->user)
                · cuenta {{ $webdev->user->email }}
            @endif
        </div>
        <span class="badge {{ $webdev->status->badge() }} fs-6">{{ $webdev->status->label() }}</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-person me-1"></i>Solicitante</div>
                <div class="card-body small">
                    <div class="row g-3">
                        <div class="col-6"><span class="text-secondary d-block">Nombre</span><strong>{{ $webdev->name }}</strong></div>
                        <div class="col-6"><span class="text-secondary d-block">Correo</span><a href="mailto:{{ $webdev->email }}">{{ $webdev->email }}</a></div>
                        <div class="col-6"><span class="text-secondary d-block">Teléfono</span>
                            @if ($webdev->phone)
                                {{ $webdev->phone }} · <a href="https://wa.me/51{{ preg_replace('/\D/', '', $webdev->phone) }}" target="_blank" rel="noopener">WhatsApp</a>
                            @else — @endif
                        </div>
                        <div class="col-6"><span class="text-secondary d-block">Empresa</span>{{ $webdev->company ?? '—' }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Tipo de proyecto</span>{{ str_replace('_', ' ', $webdev->project_type) }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Paquete de interés</span>
                            @if ($webdev->product)
                                <a href="{{ route('admin.products.edit', $webdev->product) }}">{{ $webdev->product->name }}</a>
                            @else A medida @endif
                        </div>
                        <div class="col-6"><span class="text-secondary d-block">Presupuesto referencial</span>{{ $webdev->budget_range ? str_replace('_', ' ', $webdev->budget_range) : '—' }}</div>
                        <div class="col-6"><span class="text-secondary d-block">Plazo deseado</span>{{ $webdev->deadline ? str_replace('_', ' ', $webdev->deadline) : '—' }}</div>
                    </div>
                </div>
            </div>

            <div class="card admin-card">
                <div class="card-header"><i class="bi bi-card-text me-1"></i>Descripción del proyecto</div>
                <div class="card-body">
                    <p class="mb-0" style="white-space: pre-line;">{{ $webdev->description }}</p>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card admin-card">
                <div class="card-header"><i class="bi bi-pencil-square me-1"></i>Gestión comercial</div>
                <div class="card-body">
                    @if ($webdev->quoted_amount !== null)
                        <div class="alert alert-info py-2 small">
                            Cotizado: <strong>@money($webdev->quoted_amount)</strong>
                            @if ($webdev->quoted_at) · {{ $webdev->quoted_at->format('d/m/Y H:i') }} @endif
                        </div>
                    @endif
                    <form action="{{ route('admin.webdev.update', $webdev) }}" method="POST">
                        @csrf
                        <label class="form-label small fw-semibold">Estado *</label>
                        <select name="status" class="form-select form-select-sm mb-3">
                            @foreach ($statuses as $s)
                                <option value="{{ $s->value }}" @selected(old('status', $webdev->status->value) === $s->value)>{{ $s->label() }}</option>
                            @endforeach
                        </select>
                        <label class="form-label small fw-semibold">Monto cotizado ({{ config('catalog.currency') }})</label>
                        <input type="number" step="0.01" min="0" name="quoted_amount" value="{{ old('quoted_amount', $webdev->quoted_amount) }}" class="form-control form-control-sm mb-3" placeholder="Ej. 2500.00">
                        <label class="form-label small fw-semibold">Notas internas</label>
                        <textarea name="admin_notes" rows="5" class="form-control form-control-sm mb-3" maxlength="3000" placeholder="Acuerdos, alcance, próximos pasos…">{{ old('admin_notes', $webdev->admin_notes) }}</textarea>
                        <button class="btn btn-primary btn-sm w-100 fw-semibold"><i class="bi bi-check-lg me-1"></i>Guardar gestión</button>
                        <div class="admin-help mt-2">Al guardar un monto se registra la fecha de cotización. «Ganada» aquí no crea servicios: los paquetes se contratan por checkout.</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
