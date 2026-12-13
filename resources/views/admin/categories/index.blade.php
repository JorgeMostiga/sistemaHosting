@extends('layouts.admin')

@section('title', 'Categorías · Panel admin')
@section('page-title', 'Catálogo · Categorías')

@section('content')
<div data-page="admin-categories">
    <div class="card admin-card mb-4">
        <div class="card-header"><i class="bi bi-plus-lg me-1"></i>Nueva categoría</div>
        <div class="card-body">
            <form action="{{ route('admin.categories.store') }}" method="POST" class="row g-2 align-items-end">
                @csrf
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Tipo *</label>
                    <select name="type" class="form-select form-select-sm" required>
                        @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label small fw-semibold mb-1">Nombre *</label>
                    <input type="text" name="name" class="form-control form-control-sm" maxlength="120" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Padre</label>
                    <select name="parent_id" class="form-select form-select-sm">
                        <option value="">— raíz —</option>
                        @foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold mb-1">Icono (bi-*)</label>
                    <input type="text" name="icon" class="form-control form-control-sm" maxlength="60" placeholder="bi-hdd-stack">
                </div>
                <div class="col-4 col-md-1">
                    <label class="form-label small fw-semibold mb-1">Orden</label>
                    <input type="number" name="sort_order" class="form-control form-control-sm" value="0" min="0">
                </div>
                <div class="col-4 col-md-1 form-check ms-2 mb-1">
                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="cat-new-active" checked>
                    <label for="cat-new-active" class="form-check-label small">Activa</label>
                </div>
                <div class="col-4 col-md-1 text-end">
                    <button class="btn btn-warning btn-sm fw-semibold"><i class="bi bi-plus-lg"></i> Crear</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card admin-card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr><th>Categoría</th><th>Tipo</th><th>Padre</th><th class="text-center">Productos</th><th>Estado</th><th class="text-end">Acciones</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td>
                                    <i class="bi {{ $category->icon ?: 'bi-folder' }} me-1 text-primary"></i>
                                    <span class="fw-semibold">{{ $category->name }}</span>
                                    <div class="small text-secondary font-monospace">{{ $category->slug }}</div>
                                </td>
                                <td class="small">{{ $category->type->label() }}</td>
                                <td class="small">{{ $category->parent?->name ?? '—' }}</td>
                                <td class="text-center">{{ $category->products_count }}</td>
                                <td><span class="badge {{ $category->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $category->is_active ? 'Activa' : 'Inactiva' }}</span></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#cat-edit-{{ $category->id }}"><i class="bi bi-pencil"></i></button>
                                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" data-confirm="¿Eliminar «{{ $category->name }}»? Solo si no tiene productos ni subcategorías.">
                                            @csrf
                                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr class="admin-edit-row">
                                <td colspan="6">
                                    <div class="collapse" id="cat-edit-{{ $category->id }}">
                                        <div class="admin-edit-box">
                                            <form action="{{ route('admin.categories.update', $category) }}" method="POST" class="row g-2 align-items-end">
                                                @csrf
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small fw-semibold mb-1">Tipo *</label>
                                                    <select name="type" class="form-select form-select-sm">
                                                        @foreach ($types as $t)<option value="{{ $t->value }}" @selected($category->type === $t)>{{ $t->label() }}</option>@endforeach
                                                    </select>
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small fw-semibold mb-1">Nombre *</label>
                                                    <input type="text" name="name" value="{{ $category->name }}" class="form-control form-control-sm" maxlength="120" required>
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small fw-semibold mb-1">Slug</label>
                                                    <input type="text" name="slug" value="{{ $category->slug }}" class="form-control form-control-sm font-monospace" maxlength="140">
                                                </div>
                                                <div class="col-6 col-md-2">
                                                    <label class="form-label small fw-semibold mb-1">Padre</label>
                                                    <select name="parent_id" class="form-select form-select-sm">
                                                        <option value="">— raíz —</option>
                                                        @foreach ($categories as $c)
                                                            @if ($c->id !== $category->id)
                                                                <option value="{{ $c->id }}" @selected($category->parent_id === $c->id)>{{ $c->name }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-6 col-md-1">
                                                    <label class="form-label small fw-semibold mb-1">Icono</label>
                                                    <input type="text" name="icon" value="{{ $category->icon }}" class="form-control form-control-sm" maxlength="60">
                                                </div>
                                                <div class="col-4 col-md-1">
                                                    <label class="form-label small fw-semibold mb-1">Orden</label>
                                                    <input type="number" name="sort_order" value="{{ $category->sort_order }}" class="form-control form-control-sm" min="0">
                                                </div>
                                                <div class="col-4 col-md-1 form-check ms-2 mb-1">
                                                    <input type="checkbox" name="is_active" value="1" class="form-check-input" id="cat-active-{{ $category->id }}" @checked($category->is_active)>
                                                    <label for="cat-active-{{ $category->id }}" class="form-check-label small">Activa</label>
                                                </div>
                                                <div class="col-4 col-md-1 text-end">
                                                    <button class="btn btn-primary btn-sm"><i class="bi bi-check-lg"></i> Guardar</button>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label small fw-semibold mb-1">Descripción</label>
                                                    <input type="text" name="description" value="{{ $category->description }}" class="form-control form-control-sm" maxlength="1000">
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-secondary p-4">Sin categorías.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
