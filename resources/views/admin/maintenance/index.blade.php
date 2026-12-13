@extends('layouts.admin')

@section('title', 'Mantenimiento · Panel admin')
@section('page-title', 'Sistema · Mantenimiento sin SSH')

@section('content')
<div data-page="admin-maintenance">
    <div class="alert alert-info small">
        <i class="bi bi-info-circle me-1"></i>
        Este panel reemplaza a los comandos de consola en hosting compartido (Ferozo). Tras cada deploy con cambios de esquema:
        <strong>Migrar</strong> → <strong>Limpiar cachés</strong> → (opcional) <strong>Optimizar</strong>. El instalador <code>/setup</code> sigue existiendo para el primer arranque con BD vacía.
    </div>

    @if (session('output'))
        <div class="card admin-card mb-4">
            <div class="card-header"><i class="bi bi-terminal me-1"></i>Salida del último comando</div>
            <div class="card-body"><pre class="admin-output mb-0">{{ session('output') }}</pre></div>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-lightning-charge me-1"></i>Acciones</div>
                <div class="card-body d-grid gap-2">
                    <form action="{{ route('admin.maintenance.migrate') }}" method="POST" data-confirm="¿Ejecutar migrate --force? (no borra datos)">
                        @csrf
                        <button class="btn btn-primary w-100"><i class="bi bi-database-up me-1"></i>Migrar (migrate --force)</button>
                    </form>
                    <form action="{{ route('admin.maintenance.seed') }}" method="POST" data-confirm="¿Ejecutar los seeders idempotentes? (no duplican datos)">
                        @csrf
                        <button class="btn btn-outline-primary w-100"><i class="bi bi-seedling me-1"></i>Sembrar datos demo (db:seed)</button>
                    </form>
                    <form action="{{ route('admin.maintenance.clear') }}" method="POST">
                        @csrf
                        <button class="btn btn-outline-secondary w-100"><i class="bi bi-eraser me-1"></i>Limpiar cachés (optimize:clear)</button>
                    </form>
                    <form action="{{ route('admin.maintenance.cache') }}" method="POST" data-confirm="¿Generar cachés de config, rutas y vistas? Limpia primero si cambiaste el .env.">
                        @csrf
                        <button class="btn btn-outline-secondary w-100"><i class="bi bi-rocket me-1"></i>Optimizar (config/route/view:cache)</button>
                    </form>
                    <form action="{{ route('admin.maintenance.smoke') }}" method="POST" data-confirm="¿Ejecutar el smoke test completo (Fases 2-4)? Crea datos de prueba y los revierte.">
                        @csrf
                        <button class="btn btn-warning w-100 fw-semibold"><i class="bi bi-clipboard-check me-1"></i>Ejecutar smoke test</button>
                    </form>
                </div>
            </div>

            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-hdd me-1"></i>Conteos</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @foreach ($counts as $label => $count)
                                <tr><td class="text-capitalize">{{ $label }}</td><td class="text-end fw-semibold">{{ $count }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card admin-card">
                <div class="card-header"><i class="bi bi-folder-check me-1"></i>Carpetas escribibles</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @foreach ($writable as $path => $ok)
                            <li class="list-group-item d-flex justify-content-between align-items-center small">
                                <code>{{ $path }}</code>
                                <span class="badge {{ $ok ? 'text-bg-success' : 'text-bg-danger' }}">{{ $ok ? 'OK' : 'SIN PERMISOS' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-gear me-1"></i>Entorno</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            @foreach ($info as $label => $value)
                                <tr><td class="text-secondary" style="width: 40%;">{{ $label }}</td><td class="font-monospace small">{{ $value }}</td></tr>
                            @endforeach
                            <tr>
                                <td class="text-secondary">Cachés generadas</td>
                                <td class="small">
                                    @foreach ($cached as $kind => $on)
                                        <span class="badge {{ $on ? 'text-bg-success' : 'text-bg-secondary' }} me-1">{{ $kind }}: {{ $on ? 'sí' : 'no' }}</span>
                                    @endforeach
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card admin-card">
                <div class="card-header"><i class="bi bi-clipboard-check me-1"></i>Último smoke test</div>
                <div class="card-body">
                    @if ($smoke)
                        <pre class="admin-output mb-0">{{ \App\Support\SmokeTest::formatText($smoke) }}</pre>
                    @else
                        <p class="text-secondary small mb-0">Sin reporte todavía. Ejecuta el smoke test o abre <code>/setup?smoke=1</code>.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
