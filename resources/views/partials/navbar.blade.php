@php
    $cartCount = app(\App\Services\Cart::class)->rawCount();
    $navLinks = [
        ['route' => 'hosting.index', 'label' => 'Hosting'],
        ['route' => 'domains.index', 'label' => 'Dominios'],
        ['route' => 'vps.index', 'label' => 'VPS'],
        ['route' => 'dedicated.index', 'label' => 'Dedicados'],
        ['route' => 'webdev.index', 'label' => 'Desarrollo Web'],
        ['route' => 'systems.index', 'label' => 'Sistemas'],
    ];
@endphp
<nav class="navbar navbar-expand-lg bg-white shadow-sm sticky-top hs-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
            <span class="brand-mark"><i class="bi bi-hdd-stack-fill"></i></span>
            <span>Hosting<span class="text-warning">Store</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav mx-auto gap-lg-1">
                @foreach ($navLinks as $link)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs($link['route']) ? 'active fw-semibold' : '' }}" href="{{ route($link['route']) }}">{{ $link['label'] }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0">
                <a href="{{ route('cart.index') }}" class="btn btn-outline-primary position-relative" aria-label="Carrito">
                    <i class="bi bi-cart3"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-warning {{ $cartCount === 0 ? 'd-none' : '' }}" data-cart-count>{{ $cartCount }}</span>
                </a>
                @guest
                    <a href="{{ route('login') }}" class="btn btn-outline-primary"><i class="bi bi-person me-1"></i>Ingresar</a>
                    <a href="{{ route('register') }}" class="btn btn-warning fw-semibold d-none d-lg-inline-block">Crear cuenta</a>
                @endguest
                @auth
                    <div class="dropdown">
                        <button class="btn btn-primary dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <x-avatar :user="auth()->user()" :size="24" />
                            {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow">
                            <li><a class="dropdown-item" href="{{ route('account.dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Mi cuenta</a></li>
                            <li><a class="dropdown-item" href="{{ route('account.orders.index') }}"><i class="bi bi-receipt me-2"></i>Mis órdenes</a></li>
                            <li><a class="dropdown-item" href="{{ route('account.profile') }}"><i class="bi bi-person-gear me-2"></i>Mis datos</a></li>
                            <li><a class="dropdown-item" href="{{ route('reviews.index') }}#mis-resenas"><i class="bi bi-star me-2"></i>Mis reseñas</a></li>
                            @if (auth()->user()->isAdmin())
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item fw-semibold" href="{{ route('admin.dashboard') }}"><i class="bi bi-shield-lock me-2"></i>Panel admin</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Cerrar sesión</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</nav>
