@extends('layouts.public')

@section('title', 'Sistemas ya hechos · POS, Reservas y Ecommerce listos para usar · HostingStore')
@section('meta_description', 'Sistemas listos para implementar: POS con inventario, reservas online y tienda ecommerce. Licencia de pago único o suscripción, demo, instalación y soporte.')

@section('content')
<section class="hs-page-head" data-page="systems">
    <div class="container py-5">
        <span class="hs-overline text-warning">Software listo</span>
        <h1 class="h2 fw-bold text-white mb-2">Sistemas ya hechos</h1>
        <p class="text-white-50 mb-0">Licencia, demo, instalación y soporte. Implementa en días lo que tomaría meses desarrollar.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            @foreach ($products as $product)
                @php
                    $system = $product->softwareSystem;
                    $sp = $product->startingPrice();
                    $m = $product->priceFor(\App\Enums\BillingCycle::Monthly);
                    $a = $product->priceFor(\App\Enums\BillingCycle::Annual);
                    $toggleable = $m && $a;
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card plan-card h-100" data-price-scope>
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="small text-secondary">{{ $product->category?->name }}</span>
                                @if ($system)<span class="badge text-bg-light border">v{{ $system->current_version }}</span>@endif
                            </div>
                            <h2 class="h5 fw-bold mt-1">{{ $product->name }}</h2>
                            <p class="small text-secondary">{{ $product->summary }}</p>

                            @if ($system)
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    <span class="badge text-bg-primary">{{ $system->license_model->label() }}</span>
                                    <span class="badge text-bg-light border">{{ $system->license_scope->label() }}</span>
                                    <span class="badge text-bg-light border">{{ $system->delivery->label() }}</span>
                                </div>
                                <div class="d-flex flex-wrap gap-1 mb-3">
                                    @foreach (array_slice($system->modules ?? [], 0, 6) as $module)
                                        <span class="spec-chip">{{ $module }}</span>
                                    @endforeach
                                </div>
                            @endif

                            @if ($toggleable)
                                <div class="mb-2">@include('partials.compare.toggle')</div>
                                <div class="plan-price my-1">@include('partials.compare.price-cell', ['product' => $product])</div>
                            @elseif ($sp)
                                <div class="plan-price my-2">
                                    <span class="amount">@money($sp->price)</span><span class="suffix">{{ $sp->cycle->suffix() }}</span>
                                </div>
                            @endif

                            <div class="mt-auto d-grid gap-2 pt-3">
                                <div class="d-flex gap-2">
                                    <a href="{{ route('product.show', $product->slug) }}" class="btn btn-outline-primary btn-sm flex-grow-1">Ver detalle</a>
                                    @if ($system?->demo_url)
                                        <a href="{{ $system->demo_url }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm"><i class="bi bi-play-circle me-1"></i>Demo</a>
                                    @endif
                                </div>
                                @if ($sp)
                                    <form action="{{ route('cart.add') }}" method="POST" data-cart-form>
                                        @csrf
                                        <input type="hidden" name="kind" value="product">
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <input type="hidden" name="cycle" value="{{ $sp->cycle->value }}" data-cycle-input>
                                        <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-cart-plus me-1"></i>Agregar al carrito</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="alert alert-light border mt-4 mb-0">
            <i class="bi bi-lightbulb me-1 text-warning"></i>¿Ningún sistema encaja con tu operación? Nuestro equipo construye <a href="{{ route('webdev.index') }}#cotizacion" class="alert-link">sistemas a medida</a> con la misma base tecnológica.
        </div>
    </div>
</section>
@endsection
