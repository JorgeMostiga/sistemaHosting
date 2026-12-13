@extends('layouts.admin')

@section('title', 'Entregas · Panel admin')
@section('page-title', 'Entregas de sistemas licenciados')

@section('content')
<div data-page="admin-deliveries">
    <div class="admin-filter-bar mb-3">
        <form method="GET" action="{{ route('admin.deliveries.index') }}" class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-5">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Licencia, sistema o cliente…">
            </div>
            <div class="col-12 col-md-4 text-end">
                <button class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-secondary btn-sm">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Licencia</th><th>Sistema</th><th>Cliente</th><th>Método</th><th>Versión</th><th>Estado</th><th>Entregado</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($deliveries as $delivery)
                            <tr>
                                <td><code>{{ $delivery->license_key }}</code><div class="small text-secondary">{{ $delivery->licenses }} licencia(s)</div></td>
                                <td class="fw-semibold">{{ $delivery->product?->name }}</td>
                                <td class="small">{{ $delivery->service?->user?->name }}<div class="text-secondary">{{ $delivery->service?->user?->email }}</div></td>
                                <td class="small">{{ $delivery->delivery_method->label() }}</td>
                                <td class="small font-monospace">{{ $delivery->version?->version ?? '—' }}</td>
                                <td><span class="badge {{ $delivery->status->badge() }}">{{ $delivery->status->label() }}</span></td>
                                <td class="small">{{ $delivery->delivered_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.deliveries.show', $delivery) }}">Gestionar</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-secondary p-4">No hay entregas con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $deliveries->links() }}</div>
</div>
@endsection
