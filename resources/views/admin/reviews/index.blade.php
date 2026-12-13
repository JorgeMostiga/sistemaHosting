@extends('layouts.admin')

@section('title', 'Reseñas · Panel admin')
@section('page-title', 'Comunidad · Reseñas de clientes')

@section('content')
<div data-page="admin-reviews">
    @php
        $tabs = [
            ['value' => '', 'label' => 'Todas', 'total' => array_sum($counts->all())],
            ['value' => 'pending', 'label' => 'Pendientes', 'total' => (int) ($counts['pending'] ?? 0)],
            ['value' => 'approved', 'label' => 'Aprobadas', 'total' => (int) ($counts['approved'] ?? 0)],
            ['value' => 'rejected', 'label' => 'Rechazadas', 'total' => (int) ($counts['rejected'] ?? 0)],
        ];
    @endphp
    <div class="admin-filter-bar mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <ul class="nav nav-pills gap-1">
                @foreach ($tabs as $tab)
                    <li class="nav-item">
                        <a class="nav-link py-1 px-3 {{ ($status?->value ?? '') === $tab['value'] ? 'active' : '' }}"
                           href="{{ route('admin.reviews.index', array_filter(['status' => $tab['value'], 'q' => $q])) }}">
                            {{ $tab['label'] }} <span class="badge text-bg-light border ms-1">{{ $tab['total'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <form method="GET" action="{{ route('admin.reviews.index') }}" class="d-flex gap-2">
                @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Buscar texto, cliente o correo…" style="min-width: 220px;">
                <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Cliente</th><th>Producto</th><th>Reseña</th>
                            <th>Fecha</th><th>Estado</th><th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reviews as $review)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <x-avatar :user="$review->user" :size="34" />
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-truncate">{{ $review->user?->name ?? '—' }}</div>
                                            <div class="small text-secondary text-truncate">{{ $review->user?->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="small">
                                    @if ($review->product)
                                        <a href="{{ route('admin.products.edit', $review->product) }}" class="text-decoration-none">{{ $review->product->name }}</a>
                                    @else
                                        <span class="badge text-bg-light border">General</span>
                                    @endif
                                </td>
                                <td class="small" style="max-width: 380px;">
                                    <x-stars :rating="$review->rating" class="small" />
                                    @if ($review->title)<div class="fw-bold">{{ $review->title }}</div>@endif
                                    <div class="text-secondary">{{ \Illuminate\Support\Str::limit($review->body, 200) }}</div>
                                </td>
                                <td class="small text-nowrap">{{ $review->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    <span class="badge {{ $review->status->badge() }}">{{ $review->status->label() }}</span>
                                    @if ($review->is_featured)<span class="badge text-bg-warning">Destacada</span>@endif
                                    @if ($review->admin_note)
                                        <div class="small text-secondary mt-1" title="Nota de moderación"><i class="bi bi-chat-left-text me-1"></i>{{ $review->admin_note }}</div>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                        @if ($review->status !== \App\Enums\ReviewStatus::Approved)
                                            <form action="{{ route('admin.reviews.status', $review) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="status" value="approved">
                                                <button class="btn btn-success btn-sm" title="Aprobar y publicar"><i class="bi bi-check-lg"></i> Aprobar</button>
                                            </form>
                                        @endif
                                        @if ($review->status !== \App\Enums\ReviewStatus::Rejected)
                                            <form action="{{ route('admin.reviews.status', $review) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="status" value="rejected">
                                                <button class="btn btn-outline-danger btn-sm" title="Rechazar (deja de mostrarse)"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        @endif
                                        @if ($review->status === \App\Enums\ReviewStatus::Approved)
                                            <form action="{{ route('admin.reviews.feature', $review) }}" method="POST">
                                                @csrf
                                                <button class="btn btn-outline-warning btn-sm" title="{{ $review->is_featured ? 'Quitar de destacadas' : 'Destacar en portada' }}">
                                                    <i class="bi bi-award{{ $review->is_featured ? '-fill' : '' }}"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form action="{{ route('admin.reviews.destroy', $review) }}" method="POST" data-confirm="¿Eliminar definitivamente esta reseña?">
                                            @csrf
                                            <button class="btn btn-outline-secondary btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-secondary p-4">No hay reseñas con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $reviews->links() }}</div>
</div>
@endsection
