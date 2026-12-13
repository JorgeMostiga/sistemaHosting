@php
    $accountLinks = [
        ['route' => 'account.dashboard', 'label' => 'Resumen', 'icon' => 'bi-speedometer2'],
        ['route' => 'account.services', 'label' => 'Servicios', 'icon' => 'bi-hdd-stack'],
        ['route' => 'account.domains', 'label' => 'Dominios', 'icon' => 'bi-globe2'],
        ['route' => 'account.systems', 'label' => 'Sistemas', 'icon' => 'bi-box-seam'],
        ['route' => 'account.projects', 'label' => 'Proyectos web', 'icon' => 'bi-code-slash'],
        ['route' => 'account.orders.index', 'label' => 'Órdenes', 'icon' => 'bi-receipt'],
        ['route' => 'account.profile', 'label' => 'Mis datos', 'icon' => 'bi-person-gear'],
        ['route' => 'reviews.index', 'label' => 'Mis reseñas', 'icon' => 'bi-star'],
    ];
@endphp
<ul class="nav nav-pills hs-account-nav gap-1 mb-4 flex-nowrap overflow-auto pb-1">
    @foreach ($accountLinks as $link)
        <li class="nav-item">
            <a class="nav-link text-nowrap {{ request()->routeIs($link['route']) || (str_contains($link['route'], 'orders') && request()->routeIs('account.orders.*')) ? 'active' : '' }}"
               href="{{ route($link['route']) }}">
                <i class="bi {{ $link['icon'] }} me-1"></i>{{ $link['label'] }}
            </a>
        </li>
    @endforeach
</ul>
