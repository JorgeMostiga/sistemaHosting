@extends('layouts.admin')

@section('title', 'Productos · Panel admin')
@section('page-title', 'Catálogo · Productos')

@section('content')
<div data-page="admin-products">
    <div class="admin-filter-bar mb-3">
        <form method="GET" action="{{ route('admin.products.index') }}" class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="type" class="form-select form-select-sm">
                    <option value="">Todos los tipos</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->value }}" @selected($type === $t)>{{ $t->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">Activos e inactivos</option>
                    <option value="active" @selected($status === 'active')>Solo activos</option>
                    <option value="inactive" @selected($status === 'inactive')>Solo inactivos</option>
                </select>
            </div>
            <div class="col-8 col-md-4">
                <input type="text" name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Buscar por nombre o slug…">
            </div>
            <div class="col-4 col-md-3 d-flex gap-2 justify-content-end">
                <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-search"></i> Filtrar</button>
                <a href="{{ route('admin.products.create') }}" class="btn btn-warning btn-sm fw-semibold"><i class="bi bi-plus-lg"></i> Nuevo</a>
            </div>
        </form>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Producto</th><th>Tipo / categoría</th><th>Precios</th><th>Aprovisionamiento</th>
                            <th class="text-center">Contratos</th><th>Estado</th><th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $product->name }}</div>
                                    <div class="small text-secondary font-monospace">{{ $product->slug }}</div>
                                </td>
                                <td class="small">
                                    <span class="spec-chip"><i class="bi {{ $product->type->icon() }} me-1"></i>{{ $product->type->label() }}</span>
                                    <div class="text-secondary mt-1">{{ $product->category?->name }}</div>
                                </td>
                                <td class="small">
                                    @forelse ($product->prices->sortBy(fn ($p) => $p->cycle->months() ?? 0) as $price)
                                        <div class="{{ $price->is_active ? '' : 'text-decoration-line-through text-secondary' }}">
                                            {{ $price->cycle->label() }}: <strong>@money($price->price)</strong>
                                        </div>
                                    @empty
                                        <span class="text-secondary">Sin precios{{ $product->type === \App\Enums\ProductType::WebDev ? ' (cotización)' : '' }}</span>
                                    @endforelse
                                </td>
                                <td class="small">{{ $product->provisioning_mode->label() }}</td>
                                <td class="text-center">{{ $product->services_count }}</td>
                                <td>
                                    <span class="badge {{ $product->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $product->is_active ? 'Activo' : 'Inactivo' }}</span>
                                    @if ($product->is_featured)<span class="badge text-bg-warning">Destacado</span>@endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <a href="{{ route('product.show', $product->slug) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm" title="Ver en el sitio"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil"></i> Editar</a>
                                        <form action="{{ route('admin.products.toggle', $product) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-outline-{{ $product->is_active ? 'warning' : 'success' }} btn-sm" title="{{ $product->is_active ? 'Desactivar' : 'Activar' }}">
                                                <i class="bi bi-{{ $product->is_active ? 'pause' : 'play' }}-fill"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="POST" data-confirm="¿Eliminar «{{ $product->name }}»? Solo es posible si no tiene órdenes ni servicios.">
                                            @csrf
                                            <button class="btn btn-outline-danger btn-sm" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-secondary p-4">No hay productos con esos filtros.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="mt-3">{{ $products->links() }}</div>
</div>
@endsection
