@extends('layouts.public')

@section('title', 'Servidores Dedicados en Perú y USA · HostingStore')
@section('meta_description', 'Servidores dedicados con CPU Intel Xeon, RAM ECC, RAID por hardware y uplink de 1 Gbps. Datacenter en Lima y Dallas. Aprovisionamiento asistido.')

@section('content')
<section class="hs-page-head" data-page="dedicated">
    <div class="container py-5">
        <span class="hs-overline text-warning">Hardware dedicado</span>
        <h1 class="h2 fw-bold text-white mb-2">Servidores Dedicados</h1>
        <p class="text-white-50 mb-0">Recursos físicos exclusivos para cargas críticas. Aprovisionamiento asistido por nuestro equipo técnico.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <div class="row g-4 mb-5">
            @foreach ($products as $product)
                @php $server = $product->dedicatedServer; @endphp
                <div class="col-lg-6">
                    <div class="card plan-card h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start">
                                <h2 class="h5 fw-bold mb-1">{{ $product->name }}</h2>
                                @if ($product->badge)<span class="badge text-bg-warning">{{ $product->badge }}</span>@endif
                            </div>
                            <p class="small text-secondary">{{ $product->summary }}</p>
                            @if ($server)
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <span class="spec-chip"><i class="bi bi-geo-alt me-1"></i>{{ $server->datacenter }}</span>
                                    <span class="spec-chip"><i class="bi bi-clock me-1"></i>Entrega: {{ $server->setup_days }} días hábiles</span>
                                    <span class="spec-chip {{ $server->inStock() ? 'text-success' : 'text-secondary' }}">
                                        <i class="bi bi-box-seam me-1"></i>{{ $server->stock === null ? 'Bajo pedido' : 'Stock: '.$server->stock }}
                                    </span>
                                </div>
                            @endif
                            <ul class="list-unstyled small d-grid gap-2 mb-3">
                                @foreach (array_slice($product->features ?? [], 0, 4) as $feature)
                                    <li><i class="bi bi-check2 text-success me-2"></i>{{ $feature }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ route('product.show', $product->slug) }}" class="btn btn-primary btn-sm">Ver detalle y contratar</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @include('partials.compare.dedicated', ['products' => $products])

        <div class="alert alert-info mt-4 mb-0">
            <i class="bi bi-info-circle me-1"></i>Los servidores dedicados se aprovisionan de forma <strong>asistida</strong>: tras el pago, nuestro equipo valida el stock y te coordina la entrega ({{ $products->min(fn ($p) => $p->dedicatedServer?->setup_days ?? 0) }}–{{ $products->max(fn ($p) => $p->dedicatedServer?->setup_days ?? 0) }} días hábiles).
        </div>
    </div>
</section>
@endsection
