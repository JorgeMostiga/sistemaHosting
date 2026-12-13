<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Panel admin · HostingStore')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body class="hs-admin">
@php
    $pendingOrders = \App\Models\Order::status(\App\Enums\OrderStatus::Pending)->count();
    $newRequests = \App\Models\WebdevRequest::status(\App\Enums\WebdevRequestStatus::New)->count();
    $pendingDeliveries = \App\Models\SystemDelivery::status(\App\Enums\DeliveryStatus::Pending)->count();
    $pendingReviews = \App\Models\Review::status(\App\Enums\ReviewStatus::Pending)->count();
    $adminNav = [
        ['section' => 'Principal'],
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
        ['section' => 'Catálogo'],
        ['route' => 'admin.products.index', 'match' => 'admin.products.*', 'icon' => 'bi-box-seam', 'label' => 'Productos'],
        ['route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'icon' => 'bi-diagram-3', 'label' => 'Categorías'],
        ['route' => 'admin.tlds.index', 'match' => 'admin.tlds.*', 'icon' => 'bi-globe2', 'label' => 'Dominios / TLDs'],
        ['section' => 'Ventas'],
        ['route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'icon' => 'bi-receipt', 'label' => 'Órdenes', 'badge' => $pendingOrders],
        ['route' => 'admin.services.index', 'match' => 'admin.services.*', 'icon' => 'bi-hdd-stack', 'label' => 'Servicios'],
        ['section' => 'Proyectos y entregas'],
        ['route' => 'admin.webdev.index', 'match' => 'admin.webdev.*', 'icon' => 'bi-code-slash', 'label' => 'Solicitudes web', 'badge' => $newRequests],
        ['route' => 'admin.deliveries.index', 'match' => 'admin.deliveries.*', 'icon' => 'bi-key', 'label' => 'Entregas de sistemas', 'badge' => $pendingDeliveries],
        ['section' => 'Comunidad'],
        ['route' => 'admin.reviews.index', 'match' => 'admin.reviews.*', 'icon' => 'bi-star', 'label' => 'Reseñas', 'badge' => $pendingReviews],
        ['section' => 'Sistema'],
        ['route' => 'admin.maintenance.index', 'match' => 'admin.maintenance.*', 'icon' => 'bi-tools', 'label' => 'Mantenimiento'],
    ];
@endphp
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a href="{{ route('admin.dashboard') }}" class="admin-brand">
            <span class="brand-mark"><i class="bi bi-hdd-stack-fill"></i></span>
            <span>Hosting<span class="text-warning">Store</span> <small class="d-block admin-brand-sub">Panel admin</small></span>
        </a>
        <nav class="admin-nav px-2 pb-3">
            @foreach ($adminNav as $item)
                @if (isset($item['section']))
                    <div class="admin-nav-section">{{ $item['section'] }}</div>
                @else
                    <a class="nav-link {{ request()->routeIs($item['match']) ? 'active' : '' }}" href="{{ route($item['route']) }}">
                        <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                        @if (!empty($item['badge']))
                            <span class="badge rounded-pill text-bg-warning">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
            <div class="admin-nav-section">Sitio</div>
            <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener">
                <i class="bi bi-box-arrow-up-right"></i><span>Ver sitio público</span>
            </a>
        </nav>
    </aside>
    <div class="admin-backdrop d-none" id="admin-backdrop"></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" id="admin-sidebar-toggle" aria-label="Menú">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h1 class="h6 fw-bold mb-0 flex-grow-1 text-truncate">@yield('page-title', 'Panel')</h1>
            <div class="dropdown">
                <button class="btn btn-outline-primary btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <x-avatar :user="auth()->user()" :size="22" />
                    {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow">
                    <li><span class="dropdown-item-text small text-secondary">{{ auth()->user()->email }}</span></li>
                    <li><a class="dropdown-item" href="{{ route('account.dashboard') }}"><i class="bi bi-person me-2"></i>Mi cuenta</a></li>
                    <li><a class="dropdown-item" href="{{ route('account.profile') }}"><i class="bi bi-person-gear me-2"></i>Mis datos</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="admin-content">
            @if (session('success') || session('error') || $errors->any())
                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-1"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="bi bi-exclamation-triangle me-1"></i>Revisa los datos:</strong>
                        <ul class="mb-0 mt-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>
                @endif
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="hs-toasts" id="hs-toasts" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/site.js') }}"></script>
<script>
    (function () {
        'use strict';
        var sidebar = document.getElementById('admin-sidebar');
        var backdrop = document.getElementById('admin-backdrop');
        var toggle = document.getElementById('admin-sidebar-toggle');
        function close() { sidebar.classList.remove('is-open'); backdrop.classList.add('d-none'); }
        if (toggle) {
            toggle.addEventListener('click', function () {
                sidebar.classList.toggle('is-open');
                backdrop.classList.toggle('d-none', !sidebar.classList.contains('is-open'));
            });
        }
        if (backdrop) { backdrop.addEventListener('click', close); }
    })();
</script>
@stack('scripts')
</body>
</html>
