@extends('layouts.public')

@section('title', 'HostingStore · Hosting, Dominios, VPS, Dedicados y Software para tu negocio')

@section('content')
@php
    $heroPlan = $hosting->firstWhere('badge', 'Más vendido') ?? $hosting->first();
    $minRegister = $tlds->min(fn ($t) => (float) $t->effectiveRegisterPrice());
@endphp

{{-- HERO + BUSCADOR DE DOMINIOS --}}
<section class="hs-hero" data-page="home">
    <div class="container py-5">
        <div class="row g-4 align-items-center">
            <div class="col-lg-7">
                <span class="badge rounded-pill hs-hero-badge mb-3">Hosting · Dominios · VPS · Dedicados · Software</span>
                <h1 class="display-5 fw-bold text-white">Todo para poner tu negocio <span class="text-warning">en línea</span></h1>
                <p class="lead text-white-50 mb-4">Empieza con tu dominio y elige la infraestructura o el sistema que tu proyecto necesita. Soporte humano, en español y en soles.</p>

                @include('partials.domain-search', ['tlds' => $tlds, 'q' => '', 'selectedTld' => 'com'])

                <div class="d-flex flex-wrap gap-3 mt-4 small text-white-50">
                    <span><i class="bi bi-shield-check text-warning me-1"></i>SSL gratis</span>
                    <span><i class="bi bi-arrow-repeat text-warning me-1"></i>Migración gratuita</span>
                    <span><i class="bi bi-geo-alt text-warning me-1"></i>Datacenter en Lima</span>
                    <span><i class="bi bi-headset text-warning me-1"></i>Soporte 24/7</span>
                </div>
            </div>
            <div class="col-lg-5">
                @if ($heroPlan)
                    @php $heroPrice = $heroPlan->priceFor(\App\Enums\BillingCycle::Monthly) ?? $heroPlan->startingPrice(); @endphp
                    <div class="card border-0 shadow-lg hs-hero-card">
                        <div class="card-body p-4">
                            <span class="badge text-bg-warning mb-2">{{ $heroPlan->badge ?? 'Destacado' }}</span>
                            <h2 class="h4 fw-bold mb-1">{{ $heroPlan->name }}</h2>
                            <p class="text-secondary small mb-3">{{ $heroPlan->summary }}</p>
                            @if ($heroPrice)
                                <div class="plan-price mb-3">
                                    <span class="amount">@money($heroPrice->price)</span><span class="suffix">{{ $heroPrice->cycle->suffix() }}</span>
                                </div>
                            @endif
                            <ul class="list-unstyled small d-grid gap-2 mb-4">
                                @foreach (array_slice($heroPlan->features ?? [], 0, 4) as $feature)
                                    <li><i class="bi bi-check2-circle text-success me-2"></i>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <div class="d-flex gap-2">
                                <a href="{{ route('product.show', $heroPlan->slug) }}" class="btn btn-primary flex-grow-1">Contratar ahora</a>
                                <a href="{{ route('hosting.index') }}" class="btn btn-outline-secondary">Ver planes</a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- HOSTING --}}
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="hs-overline">Alojamiento web</span>
                <h2 class="h3 fw-bold mb-0">Planes de Hosting</h2>
            </div>
            <a href="{{ route('hosting.index') }}" class="btn btn-outline-primary btn-sm">Comparar todos <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($hosting->take(3) as $product)
                @php $sp = $product->startingPrice(); @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card plan-card h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="small text-secondary">{{ $product->category?->name }}</span>
                                @if ($product->badge)<span class="badge text-bg-warning">{{ $product->badge }}</span>@endif
                            </div>
                            <h3 class="h5 fw-bold mt-1">{{ $product->name }}</h3>
                            <p class="small text-secondary">{{ $product->summary }}</p>
                            @if ($sp)
                                <div class="plan-price my-2">
                                    <span class="amount">@money($sp->price)</span><span class="suffix">{{ $sp->cycle->suffix() }}</span>
                                </div>
                            @endif
                            <ul class="list-unstyled small d-grid gap-2 my-3">
                                @foreach (array_slice($product->features ?? [], 0, 4) as $feature)
                                    <li><i class="bi bi-check2 text-success me-2"></i>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <div class="mt-auto d-flex gap-2">
                                <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Ver detalle</a>
                                @include('partials.quick-add', ['product' => $product, 'cycle' => 'monthly'])
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- DOMINIOS --}}
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-4">
                <span class="hs-overline">Dominios</span>
                <h2 class="h3 fw-bold">Tu marca empieza con un buen dominio</h2>
                <p class="text-secondary">Registro, renovación y transferencia en .pe, .com y las extensiones que tu negocio necesita.</p>
                <a href="{{ route('domains.index') }}" class="btn btn-warning fw-semibold"><i class="bi bi-search me-1"></i>Buscar dominios</a>
            </div>
            <div class="col-lg-8">
                <div class="row g-3">
                    @foreach ($tlds->where('is_featured', true)->take(8) as $tld)
                        <div class="col-6 col-md-3">
                            <div class="tld-chip h-100">
                                <div class="fw-bold fs-5">.{{ $tld->tld }}</div>
                                <div class="text-primary fw-semibold">@money($tld->effectiveRegisterPrice())<small class="text-secondary fw-normal">/1er año</small></div>
                                @if ($tld->hasActivePromo())
                                    <s class="small text-secondary">@money($tld->register_price)</s>
                                @else
                                    <span class="small text-secondary">Renueva @money($tld->renew_price)</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
                <p class="small text-secondary mt-3 mb-0">Desde @money($minRegister) el primer año en extensiones seleccionadas.</p>
            </div>
        </div>
    </div>
</section>

{{-- VPS --}}
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="hs-overline">Servidores virtuales</span>
                <h2 class="h3 fw-bold mb-0">VPS con NVMe y acceso root</h2>
            </div>
            <a href="{{ route('vps.index') }}" class="btn btn-outline-primary btn-sm">Comparar VPS <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($vps->take(3) as $product)
                @php $sp = $product->startingPrice(); $plan = $product->vpsPlan; @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card plan-card h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="small text-secondary">{{ $product->category?->name }}</span>
                                @if ($product->badge)<span class="badge text-bg-warning">{{ $product->badge }}</span>@endif
                            </div>
                            <h3 class="h5 fw-bold mt-1">{{ $product->name }}</h3>
                            @if ($plan)
                                <div class="d-flex flex-wrap gap-2 my-2">
                                    <span class="spec-chip"><i class="bi bi-cpu me-1"></i>{{ $plan->vcpu }} vCPU</span>
                                    <span class="spec-chip"><i class="bi bi-memory me-1"></i>{{ \App\Support\Format::limit($plan->ram_gb, 'GB') }}</span>
                                    <span class="spec-chip"><i class="bi bi-device-ssd me-1"></i>{{ \App\Support\Format::limit($plan->disk_gb, 'GB') }} {{ strtoupper((string) $plan->disk_type) }}</span>
                                </div>
                            @endif
                            @if ($sp)
                                <div class="plan-price my-2">
                                    <span class="amount">@money($sp->price)</span><span class="suffix">{{ $sp->cycle->suffix() }}</span>
                                </div>
                            @endif
                            <ul class="list-unstyled small d-grid gap-2 my-3">
                                @foreach (array_slice($product->features ?? [], 0, 3) as $feature)
                                    <li><i class="bi bi-check2 text-success me-2"></i>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <div class="mt-auto d-flex gap-2">
                                <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Ver detalle</a>
                                @include('partials.quick-add', ['product' => $product, 'cycle' => 'monthly'])
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- DEDICADOS --}}
<section class="py-5 hs-band">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="hs-overline text-warning">Hardware dedicado</span>
                <h2 class="h3 fw-bold mb-0 text-white">Servidores Dedicados</h2>
            </div>
            <a href="{{ route('dedicated.index') }}" class="btn btn-warning btn-sm fw-semibold">Ver todos <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($dedicated->take(2) as $product)
                @php $sp = $product->startingPrice(); $server = $product->dedicatedServer; @endphp
                <div class="col-lg-6">
                    <div class="card border-0 shadow h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between">
                                <h3 class="h5 fw-bold">{{ $product->name }}</h3>
                                @if ($product->badge)<span class="badge text-bg-warning">{{ $product->badge }}</span>@endif
                            </div>
                            @if ($server)
                                <p class="small text-secondary mb-2">
                                    <i class="bi bi-cpu me-1"></i>{{ $server->cpu_model }} · {{ $server->cpu_cores }} núcleos ·
                                    {{ $server->ram_gb }} GB {{ $server->ram_type }}
                                </p>
                                <p class="small text-secondary"><i class="bi bi-geo-alt me-1"></i>{{ $server->datacenter }} · entrega en {{ $server->setup_days }} días hábiles</p>
                            @endif
                            @if ($sp)
                                <div class="plan-price my-2">
                                    <span class="amount">@money($sp->price)</span><span class="suffix">{{ $sp->cycle->suffix() }}</span>
                                </div>
                            @endif
                            <a href="{{ route('product.show', $product->slug) }}" class="btn btn-primary btn-sm mt-2">Configurar y contratar</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- DESARROLLO WEB --}}
<section class="py-5">
    <div class="container">
        <div class="row g-4 align-items-center">
            <div class="col-lg-5">
                <span class="hs-overline">Desarrollo Web</span>
                <h2 class="h3 fw-bold">¿Necesitas una web o un sistema a medida?</h2>
                <p class="text-secondary">Elige un paquete con alcance cerrado o cuéntanos tu idea y recibe una propuesta técnica y económica por etapas, sin costo.</p>
                <a href="{{ route('webdev.index') }}#cotizacion" class="btn btn-warning fw-semibold"><i class="bi bi-chat-square-text me-1"></i>Solicitar cotización</a>
                <a href="{{ route('webdev.index') }}" class="btn btn-outline-primary ms-2">Ver paquetes</a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    @foreach ($webdev->where('webdevPackage.kind', 'package')->take(3) as $product)
                        @php $sp = $product->startingPrice(); @endphp
                        <div class="col-md-4">
                            <div class="card plan-card h-100">
                                <div class="card-body p-3 d-flex flex-column">
                                    <h3 class="h6 fw-bold">{{ $product->name }}</h3>
                                    <p class="small text-secondary mb-2">{{ $product->webdevPackage?->pages_included }} pág. · {{ $product->webdevPackage?->estimated_weeks }} semanas</p>
                                    @if ($sp)
                                        <div class="plan-price plan-price-sm my-1">
                                            <span class="amount">@money($sp->price)</span>
                                        </div>
                                        <span class="small text-secondary">pago único</span>
                                    @endif
                                    <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm mt-auto mt-3">Ver detalle</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

{{-- SISTEMAS LISTOS --}}
<section class="py-5 bg-white border-top">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <span class="hs-overline">Software listo para usar</span>
                <h2 class="h3 fw-bold mb-0">Sistemas ya hechos</h2>
            </div>
            <a href="{{ route('systems.index') }}" class="btn btn-outline-primary btn-sm">Ver catálogo <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="row g-4">
            @foreach ($systems->take(3) as $product)
                @php $sp = $product->startingPrice(); $system = $product->softwareSystem; @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card plan-card h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="small text-secondary">{{ $product->category?->name }}</span>
                                @if ($system)<span class="badge text-bg-light border">v{{ $system->current_version }}</span>@endif
                            </div>
                            <h3 class="h5 fw-bold mt-1">{{ $product->name }}</h3>
                            <p class="small text-secondary">{{ $product->summary }}</p>
                            @if ($system)
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <span class="badge text-bg-primary">{{ $system->license_model->label() }}</span>
                                    <span class="badge text-bg-light border">{{ $system->delivery->label() }}</span>
                                </div>
                            @endif
                            @if ($sp)
                                <div class="plan-price my-2">
                                    <span class="amount">@money($sp->price)</span><span class="suffix">{{ $sp->cycle->suffix() }}</span>
                                </div>
                            @endif
                            <div class="mt-auto d-flex gap-2">
                                <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Ver detalle</a>
                                @if ($sp)
                                    @include('partials.quick-add', ['product' => $product, 'cycle' => $sp->cycle->value])
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- RESEÑAS DE CLIENTES (máx. 8: destacadas primero, luego recientes) --}}
<section class="py-5 bg-white border-top" data-reviews>
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2">
            <div>
                <span class="hs-overline">Opiniones reales</span>
                <h2 class="h3 fw-bold mb-1">Lo que dicen nuestros clientes</h2>
                @if ($reviewStats['count'] > 0)
                    <div class="d-flex align-items-center gap-2">
                        <x-stars :rating="$reviewStats['avg']" />
                        <span class="small text-secondary"><strong>{{ number_format($reviewStats['avg'], 1) }}/5</strong> · {{ $reviewStats['count'] }} {{ $reviewStats['count'] === 1 ? 'reseña' : 'reseñas' }}</span>
                    </div>
                @endif
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('reviews.index') }}#escribir" class="btn btn-warning btn-sm fw-semibold"><i class="bi bi-pencil-square me-1"></i>Escribir reseña</a>
                <a href="{{ route('reviews.index') }}" class="btn btn-outline-primary btn-sm">Ver todas <i class="bi bi-arrow-right"></i></a>
            </div>
        </div>
        @if ($reviews->isEmpty())
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 text-center text-secondary">
                    <i class="bi bi-chat-square-heart fs-1 d-block mb-2"></i>
                    <p class="mb-2">Aún no hay reseñas publicadas. ¿Ya usas HostingStore?</p>
                    <a href="{{ route('reviews.index') }}#escribir" class="btn btn-outline-primary btn-sm">Sé el primero en opinar</a>
                </div>
            </div>
        @else
            <div class="row g-3">
                @foreach ($reviews as $review)
                    <div class="col-md-6 col-lg-3">
                        @include('partials.review-card', ['review' => $review, 'limit' => 170])
                    </div>
                @endforeach
            </div>
            @if ($reviewStats['count'] > 8)
                <div class="text-center mt-4">
                    <a href="{{ route('reviews.index') }}" class="btn btn-outline-primary">Ver las {{ $reviewStats['count'] }} reseñas <i class="bi bi-arrow-right"></i></a>
                </div>
            @endif
        @endif
    </div>
</section>

{{-- CTA FINAL --}}
<section class="py-5 hs-cta">
    <div class="container text-center py-4">
        <h2 class="h3 fw-bold text-white mb-3">¿Listo para empezar tu proyecto?</h2>
        <p class="text-white-50 mb-4">Registra tu dominio, contrata tu plan o cuéntanos qué necesitas construir.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('domains.index') }}" class="btn btn-warning fw-semibold px-4"><i class="bi bi-globe2 me-1"></i>Buscar dominio</a>
            <a href="{{ route('hosting.index') }}" class="btn btn-outline-light px-4">Ver hosting</a>
            <a href="{{ route('webdev.index') }}#cotizacion" class="btn btn-outline-light px-4">Cotizar desarrollo</a>
        </div>
    </div>
</section>
@endsection
