@extends('layouts.admin')

@section('title', 'TLDs · Panel admin')
@section('page-title', 'Dominios · Extensiones y precios')

@section('content')
<div data-page="admin-tlds">
    <div class="card admin-card mb-4">
        <div class="card-header"><i class="bi bi-plus-lg me-1"></i>Nueva extensión</div>
        <div class="card-body">
            <form action="{{ route('admin.tlds.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-4 col-md-1"><label class="form-label small fw-semibold mb-1">TLD *</label><input type="text" name="tld" class="form-control form-control-sm font-monospace" placeholder="com" maxlength="30" required></div>
                <div class="col-8 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Categoría *</label>
                    <select name="category" class="form-select form-select-sm">@foreach ($categories as $c)<option value="{{ $c->value }}">{{ $c->label() }}</option>@endforeach</select>
                </div>
                <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Registro/año *</label><input type="number" step="0.01" min="0" name="register_price" class="form-control form-control-sm" required></div>
                <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Renovación/año *</label><input type="number" step="0.01" min="0" name="renew_price" class="form-control form-control-sm" required></div>
                <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Transferencia *</label><input type="number" step="0.01" min="0" name="transfer_price" class="form-control form-control-sm" required></div>
                <div class="col-4 col-md-1"><label class="form-label small fw-semibold mb-1">Orden</label><input type="number" name="sort_order" class="form-control form-control-sm" value="0" min="0"></div>
                <div class="col-4 col-md-1 form-check ms-2 mb-1"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="tld-new-active" checked><label for="tld-new-active" class="form-check-label small">Activa</label></div>
                <div class="col-4 col-md-1 text-end"><button class="btn btn-warning btn-sm fw-semibold"><i class="bi bi-plus-lg"></i> Crear</button></div>
                <div class="col-12 admin-help">Los años mín/máx (1–10), promo, whois y destacados se ajustan con «Editar» en la tabla.</div>
            </form>
        </div>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>TLD</th><th>Categoría</th><th class="text-end">Registro</th><th class="text-end">Renovación</th><th class="text-end">Transfer</th><th>Promo</th><th>Años</th><th>Estado</th><th class="text-end">Acciones</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($tlds as $tld)
                            <tr>
                                <td class="fw-bold font-monospace">.{{ $tld->tld }}</td>
                                <td class="small">{{ $tld->category->label() }}</td>
                                <td class="text-end fw-semibold">@money($tld->register_price)</td>
                                <td class="text-end">@money($tld->renew_price)</td>
                                <td class="text-end">@money($tld->transfer_price)</td>
                                <td class="small">
                                    @if ($tld->promo_register_price !== null)
                                        @money($tld->promo_register_price)
                                        @if ($tld->hasActivePromo())<span class="badge text-bg-warning">Vigente</span>@else<span class="badge text-bg-secondary">Vencida</span>@endif
                                        <div class="text-secondary">hasta {{ $tld->promo_until?->format('d/m/Y') ?? 'sin fecha' }}</div>
                                    @else — @endif
                                </td>
                                <td class="small">{{ $tld->min_years }}–{{ $tld->max_years }}</td>
                                <td>
                                    <span class="badge {{ $tld->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $tld->is_active ? 'Activa' : 'Inactiva' }}</span>
                                    @if ($tld->is_featured)<span class="badge text-bg-warning">★</span>@endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#tld-edit-{{ $tld->id }}"><i class="bi bi-pencil"></i></button>
                                        <form action="{{ route('admin.tlds.toggle', $tld) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-outline-{{ $tld->is_active ? 'warning' : 'success' }} btn-sm" title="{{ $tld->is_active ? 'Desactivar' : 'Activar' }}"><i class="bi bi-{{ $tld->is_active ? 'pause' : 'play' }}-fill"></i></button>
                                        </form>
                                        <form action="{{ route('admin.tlds.destroy', $tld) }}" method="POST" data-confirm="¿Eliminar .{{ $tld->tld }}? Solo si no tiene órdenes asociadas.">
                                            @csrf
                                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr class="admin-edit-row">
                                <td colspan="9">
                                    <div class="collapse" id="tld-edit-{{ $tld->id }}">
                                        <div class="admin-edit-box">
                                            <form action="{{ route('admin.tlds.update', $tld) }}" method="POST" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-4 col-md-1"><label class="form-label small fw-semibold mb-1">TLD *</label><input type="text" name="tld" value="{{ $tld->tld }}" class="form-control form-control-sm font-monospace" maxlength="30" required></div>
                                                <div class="col-8 col-md-2">
                                                    <label class="form-label small fw-semibold mb-1">Categoría *</label>
                                                    <select name="category" class="form-select form-select-sm">@foreach ($categories as $c)<option value="{{ $c->value }}" @selected($tld->category === $c)>{{ $c->label() }}</option>@endforeach</select>
                                                </div>
                                                <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Registro *</label><input type="number" step="0.01" min="0" name="register_price" value="{{ $tld->register_price }}" class="form-control form-control-sm" required></div>
                                                <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Renovación *</label><input type="number" step="0.01" min="0" name="renew_price" value="{{ $tld->renew_price }}" class="form-control form-control-sm" required></div>
                                                <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Transferencia *</label><input type="number" step="0.01" min="0" name="transfer_price" value="{{ $tld->transfer_price }}" class="form-control form-control-sm" required></div>
                                                <div class="col-4 col-md-1"><label class="form-label small fw-semibold mb-1">Mín. años</label><input type="number" name="min_years" value="{{ $tld->min_years }}" class="form-control form-control-sm" min="1" max="10"></div>
                                                <div class="col-4 col-md-1"><label class="form-label small fw-semibold mb-1">Máx. años</label><input type="number" name="max_years" value="{{ $tld->max_years }}" class="form-control form-control-sm" min="1" max="10"></div>
                                                <div class="col-4 col-md-1"><label class="form-label small fw-semibold mb-1">Orden</label><input type="number" name="sort_order" value="{{ $tld->sort_order }}" class="form-control form-control-sm" min="0"></div>
                                                <div class="col-6 col-md-2"><label class="form-label small fw-semibold mb-1">Promo registro</label><input type="number" step="0.01" min="0" name="promo_register_price" value="{{ $tld->promo_register_price }}" class="form-control form-control-sm" placeholder="sin promo"></div>
                                                <div class="col-6 col-md-2"><label class="form-label small fw-semibold mb-1">Promo hasta</label><input type="date" name="promo_until" value="{{ $tld->promo_until?->format('Y-m-d') }}" class="form-control form-control-sm"></div>
                                                <div class="col-8 col-md-3"><label class="form-label small fw-semibold mb-1">Servidor whois</label><input type="text" name="whois_server" value="{{ $tld->whois_server }}" class="form-control form-control-sm" maxlength="120"></div>
                                                <div class="col-12 col-md-3 d-flex flex-wrap gap-3 align-items-center mb-1">
                                                    <div class="form-check"><input type="checkbox" name="requires_documents" value="1" class="form-check-input" id="tld-docs-{{ $tld->id }}" @checked($tld->requires_documents)><label for="tld-docs-{{ $tld->id }}" class="form-check-label small">Requiere documentos</label></div>
                                                    <div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="tld-active-{{ $tld->id }}" @checked($tld->is_active)><label for="tld-active-{{ $tld->id }}" class="form-check-label small">Activa</label></div>
                                                    <div class="form-check"><input type="checkbox" name="is_featured" value="1" class="form-check-input" id="tld-feat-{{ $tld->id }}" @checked($tld->is_featured)><label for="tld-feat-{{ $tld->id }}" class="form-check-label small">Destacada</label></div>
                                                </div>
                                                <div class="col-12 text-end"><button class="btn btn-primary btn-sm"><i class="bi bi-check-lg"></i> Guardar cambios</button></div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-secondary p-4">Sin extensiones.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
