@extends('layouts.admin')

@section('title', 'Solicitudes web · Panel admin')
@section('page-title', 'Proyectos · Solicitudes de desarrollo web')

@section('content')
<div data-page="admin-webdev">
    <div class="admin-filter-bar mb-3">
        <form method="GET" action="{{ route('admin.webdev.index') }}" class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Todos los estados</option>
                    @foreach ($statuses as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-5">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Nombre, correo o empresa…">
            </div>
            <div class="col-12 col-md-4 text-end">
                <button class="btn btn-outline-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                <a href="{{ route('admin.webdev.index') }}" class="btn btn-outline-secondary btn-sm">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Referencia</th><th>Solicitante</th><th>Tipo</th><th>Paquete</th><th class="text-end">Cotizado</th><th>Estado</th><th>Fecha</th><th></th></tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $webdev)
                            <tr>
                                <td class="fw-bold font-monospace">{{ $webdev->reference() }}</td>
                                <td class="small">
                                    <div class="fw-semibold">{{ $webdev->name }}</div>
                                    <div class="text-secondary">{{ $webdev->email }}{{ $webdev->company ? ' · '.$webdev->company : '' }}</div>
                                </td>
                                <td class="small">{{ str_replace('_', ' ', $webdev->project_type) }}</td>
                                <td class="small">{{ $webdev->product?->name ?? 'A medida' }}</td>
                                <td class="text-end fw-semibold">{{ $webdev->quoted_amount !== null ? \App\Support\Format::money($webdev->quoted_amount) : '—' }}</td>
                                <td><span class="badge {{ $webdev->status->badge() }}">{{ $webdev->status->label() }}</span></td>
                                <td class="small">{{ $webdev->created_at->format('d/m/Y') }}</td>
                                <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.webdev.show', $webdev) }}">Gestionar</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-secondary p-4">No hay solicitudes con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $requests->links() }}</div>
</div>
@endsection
