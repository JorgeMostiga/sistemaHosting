@extends('layouts.public')

@section('title', $product->name.' · HostingStore')
@section('meta_description', $product->summary ?? $product->name)

@section('content')
@php
    $typeRoute = match ($product->type) {
        \App\Enums\ProductType::Hosting => 'hosting.index',
        \App\Enums\ProductType::Domains => 'domains.index',
        \App\Enums\ProductType::Vps => 'vps.index',
        \App\Enums\ProductType::Dedicated => 'dedicated.index',
        \App\Enums\ProductType::WebDev => 'webdev.index',
        \App\Enums\ProductType::Systems => 'systems.index',
    };
    $specsView = match ($product->type) {
        \App\Enums\ProductType::Hosting => 'partials.specs.hosting',
        \App\Enums\ProductType::Vps => 'partials.specs.vps',
        \App\Enums\ProductType::Dedicated => 'partials.specs.dedicated',
        \App\Enums\ProductType::WebDev => 'partials.specs.webdev',
        \App\Enums\ProductType::Systems => 'partials.specs.systems',
        default => null,
    };
    $cycles = $product->prices->where('is_active', true)
        ->sortBy(fn ($price) => $price->cycle->months() ?? PHP_INT_MAX)->values();
    $detail = $product->detail();
    $isCustomWebdev = $product->type === \App\Enums\ProductType::WebDev && $detail?->isCustom();
    $isSystems = $product->type === \App\Enums\ProductType::Systems;
@endphp

<div class="container py-4" data-page="product">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Inicio</a></li>
            <li class="breadcrumb-item"><a href="{{ route($typeRoute) }}">{{ $product->type->label() }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $product->name }}</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge text-bg-light border">{{ $product->category?->name }}</span>
                @if ($product->badge)<span class="badge text-bg-warning">{{ $product->badge }}</span>@endif
                @if ($product->provisioning_mode === \App\Enums\ProvisioningMode::Manual)
                    <span class="badge text-bg-info">Aprovisionamiento asistido</span>
                @endif
            </div>
            <h1 class="h2 fw-bold">{{ $product->name }}</h1>
            <p class="lead text-secondary">{{ $product->summary }}</p>
            @if ($product->description)
                <p class="text-secondary">{!! nl2br(e($product->description)) !!}</p>
            @endif

            @if (! empty($product->features))
                <h2 class="h5 fw-bold mt-4 mb-3">Qué incluye</h2>
                <div class="row g-2">
                    @foreach ($product->features as $feature)
                        <div class="col-md-6"><i class="bi bi-check2-circle text-success me-2"></i>{{ $feature }}</div>
                    @endforeach
                </div>
            @endif

            @if ($specsView)
                <h2 class="h5 fw-bold mt-4 mb-3">Especificaciones</h2>
                @include($specsView, ['product' => $product])
            @endif

            @if ($isSystems && $product->versions->isNotEmpty())
                <h2 class="h5 fw-bold mt-4 mb-3">Historial de versiones</h2>
                <ul class="list-group">
                    @foreach ($product->versions as $version)
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>v{{ $version->version }}</strong>
                                <span class="small text-secondary">
                                    {{ $version->released_at?->format('d/m/Y') }}
                                    @if ($version->is_current)<span class="badge text-bg-success ms-1">Actual</span>@endif
                                </span>
                            </div>
                            @if ($version->changelog)<p class="small text-secondary mb-0 mt-1">{{ $version->changelog }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm hs-buy-card">
                <div class="card-body p-4">
                    @if ($isCustomWebdev)
                        <h2 class="h5 fw-bold"><i class="bi bi-chat-square-text text-warning me-1"></i>Cotización a medida</h2>
                        <p class="small text-secondary">Este proyecto no tiene precio fijo: el alcance, la estimación y las etapas se definen contigo en una propuesta sin costo.</p>
                        <a href="{{ route('webdev.index', ['paquete' => $product->slug]) }}#cotizacion" class="btn btn-warning btn-lg fw-semibold w-100">
                            <i class="bi bi-send me-1"></i>Solicitar cotización
                        </a>
                        <p class="small text-secondary mt-3 mb-0"><i class="bi bi-clock me-1"></i>Respuesta en menos de 24 horas hábiles.</p>
                    @elseif ($cycles->isEmpty())
                        <div class="alert alert-warning mb-0">Este producto no tiene precios activos por el momento.</div>
                    @else
                        <form action="{{ route('cart.add') }}" method="POST" data-cart-form>
                            @csrf
                            <input type="hidden" name="kind" value="product">
                            <input type="hidden" name="product_id" value="{{ $product->id }}">

                            <h2 class="h6 fw-bold mb-3">Elige tu ciclo de facturación</h2>
                            <div class="d-grid gap-2 mb-3">
                                @foreach ($cycles as $price)
                                    <label class="cycle-option">
                                        <input type="radio" name="cycle" value="{{ $price->cycle->value }}" class="form-check-input" @checked($loop->first)>
                                        <span class="flex-grow-1">
                                            <strong>{{ $price->cycle->label() }}</strong>
                                            <span class="d-block small text-secondary">
                                                @if ((float) $price->setup_fee > 0)
                                                    + @money($price->setup_fee) instalación (única vez) ·
                                                @endif
                                                @if ($price->cycle->isRecurring())
                                                    renueva a @money($price->effectiveRenewalPrice()){{ $price->cycle->suffix() }}
                                                @else
                                                    pago único, sin renovaciones
                                                @endif
                                            </span>
                                        </span>
                                        <span class="text-end">
                                            <strong class="text-primary">@money($price->price)</strong>
                                            <small class="text-secondary d-block">{{ $price->cycle->suffix() ?: 'total' }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            @if ($isSystems)
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <label for="qty" class="form-label mb-0 small">Licencias:</label>
                                    <select name="qty" id="qty" class="form-select form-select-sm w-auto">
                                        @for ($i = 1; $i <= 10; $i++)
                                            <option value="{{ $i }}">{{ $i }}</option>
                                        @endfor
                                    </select>
                                </div>
                            @endif

                            <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                                <i class="bi bi-cart-plus me-1"></i>Agregar al carrito
                            </button>
                        </form>

                        <div class="d-flex justify-content-between align-items-center mt-3 small">
                            <a href="{{ route('cart.index') }}">Ver carrito <i class="bi bi-arrow-right"></i></a>
                            @if ($product->type === \App\Enums\ProductType::WebDev)
                                <a href="{{ route('webdev.index', ['paquete' => $product->slug]) }}#cotizacion">¿Necesitas ajustes? Cotiza</a>
                            @endif
                        </div>

                        <hr>
                        <ul class="list-unstyled small text-secondary d-grid gap-2 mb-0">
                            <li>
                                <i class="bi bi-lightning-charge text-warning me-2"></i>
                                @if ($product->provisioning_mode === \App\Enums\ProvisioningMode::Auto)
                                    Activación automática tras confirmar el pago.
                                @elseif ($product->type === \App\Enums\ProductType::Dedicated && $detail)
                                    Entrega asistida en {{ $detail->setup_days }} días hábiles ({{ $detail->stock === null ? 'bajo pedido' : 'stock: '.$detail->stock }}).
                                @else
                                    Aprovisionamiento asistido por nuestro equipo técnico.
                                @endif
                            </li>
                            <li><i class="bi bi-shield-check text-warning me-2"></i>Precios en soles (PEN). Impuestos se calculan en el checkout.</li>
                            <li><i class="bi bi-headset text-warning me-2"></i>Soporte en español por WhatsApp y tickets.</li>
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($related->isNotEmpty())
        <h2 class="h5 fw-bold mt-5 mb-3">También te puede interesar</h2>
        <div class="row g-4">
            @foreach ($related as $rel)
                @php $relPrice = $rel->startingPrice(); @endphp
                <div class="col-md-4">
                    <div class="card plan-card h-100">
                        <div class="card-body p-3">
                            <span class="small text-secondary">{{ $rel->category?->name }}</span>
                            <h3 class="h6 fw-bold">{{ $rel->name }}</h3>
                            @if ($relPrice)
                                <div class="plan-price plan-price-sm">
                                    <span class="amount">@money($relPrice->price)</span><span class="suffix">{{ $relPrice->cycle->suffix() }}</span>
                                </div>
                            @endif
                            <a href="{{ route('product.show', $rel->slug) }}" class="btn btn-outline-primary btn-sm mt-2">Ver detalle</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
