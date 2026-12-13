@extends('layouts.public')

@section('title', 'Desarrollo Web · Paquetes y proyectos a medida · HostingStore')
@section('meta_description', 'Paquetes de desarrollo web con alcance cerrado (landing, web corporativa, tienda online) y proyectos a medida por cotización. Propuesta técnica y económica en 24 horas.')

@section('content')
<section class="hs-page-head" data-page="webdev">
    <div class="container py-5">
        <span class="hs-overline text-warning">Desarrollo Web</span>
        <h1 class="h2 fw-bold text-white mb-2">Webs y sistemas que trabajan para tu negocio</h1>
        <p class="text-white-50 mb-0">Paquetes con alcance y precio cerrado, o un proyecto a medida cotizado por etapas.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            @foreach ($products->where('webdevPackage.kind', 'package') as $product)
                @php $sp = $product->startingPrice(); $package = $product->webdevPackage; @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card plan-card h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <h2 class="h5 fw-bold mb-1">{{ $product->name }}</h2>
                                @if ($product->badge)<span class="badge text-bg-warning">{{ $product->badge }}</span>@endif
                            </div>
                            <p class="small text-secondary">{{ $product->summary }}</p>
                            @if ($sp)
                                <div class="plan-price my-2">
                                    <span class="amount">@money($sp->price)</span>
                                </div>
                                <span class="small text-secondary mb-2">pago único</span>
                            @endif
                            @if ($package)
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="spec-chip"><i class="bi bi-files me-1"></i>{{ $package->pages_included }} páginas</span>
                                    <span class="spec-chip"><i class="bi bi-clock me-1"></i>{{ $package->estimated_weeks }} semanas</span>
                                    @if ($package->hosting_months > 0)
                                        <span class="spec-chip text-success"><i class="bi bi-hdd-stack me-1"></i>Hosting {{ $package->hosting_months }} meses</span>
                                    @endif
                                </div>
                            @endif
                            <ul class="list-unstyled small d-grid gap-2 mb-3">
                                @foreach (array_slice($product->features ?? [], 0, 5) as $feature)
                                    <li><i class="bi bi-check2 text-success me-2"></i>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <div class="mt-auto d-grid gap-2">
                                <div class="d-flex gap-2">
                                    <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Ver detalle</a>
                                    <a href="{{ route('webdev.index', ['paquete' => $product->slug]) }}#cotizacion" class="btn btn-outline-secondary btn-sm">Cotizar</a>
                                </div>
                                @if ($sp)
                                    @include('partials.quick-add', ['product' => $product, 'cycle' => 'one_time'])
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Proyecto a medida --}}
        @php $custom = $products->firstWhere('webdevPackage.kind', 'custom'); @endphp
        @if ($custom)
            <div class="card border-0 hs-custom-banner mt-4">
                <div class="card-body p-4 p-lg-5 d-flex flex-wrap align-items-center gap-4">
                    <div class="flex-grow-1">
                        <span class="badge text-bg-warning mb-2">Cotización sin costo</span>
                        <h2 class="h4 fw-bold text-white">{{ $custom->name }}</h2>
                        <p class="text-white-50 mb-0">{{ $custom->webdevPackage?->scope_notes ?? $custom->summary }}</p>
                    </div>
                    <a href="{{ route('webdev.index', ['paquete' => $custom->slug]) }}#cotizacion" class="btn btn-warning btn-lg fw-semibold px-4">
                        <i class="bi bi-chat-square-text me-1"></i>Solicitar cotización
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>

{{-- Etapas --}}
<section class="py-5 bg-white border-top border-bottom">
    <div class="container">
        <h2 class="h4 fw-bold text-center mb-5">Así trabajamos tu proyecto</h2>
        <div class="row g-4 text-center">
            @foreach ([
                ['bi-search', '1. Relevamiento', 'Entendemos tu negocio, usuarios y funcionalidades clave.'],
                ['bi-file-earmark-text', '2. Propuesta', 'Alcance, cronograma por etapas y presupuesto cerrado.'],
                ['bi-palette', '3. Diseño', 'Prototipo visual aprobado por ti antes de programar.'],
                ['bi-code-slash', '4. Desarrollo', 'Construcción por hitos con demos y revisiones.'],
                ['bi-rocket-takeoff', '5. Lanzamiento', 'Publicación, capacitación y soporte post-lanzamiento.'],
            ] as [$icon, $title, $text])
                <div class="col-6 col-md">
                    <div class="step-circle mx-auto mb-3"><i class="bi {{ $icon }}"></i></div>
                    <h3 class="h6 fw-bold">{{ $title }}</h3>
                    <p class="small text-secondary mb-0">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- Formulario de cotización --}}
<section class="py-5" id="cotizacion">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                @include('partials.webdev-quote-form', ['products' => $products, 'selectedPackage' => $selectedPackage])
            </div>
        </div>
    </div>
</section>
@endsection
