@extends('layouts.public')

@section('title', 'Mis sistemas · HostingStore')

@section('content')
<div class="container py-5" data-page="account-systems">
    <h1 class="h3 fw-bold mb-4">Mis sistemas</h1>
    @include('partials.account-nav')

    @if ($services->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <i class="bi bi-box-seam display-4 text-secondary"></i>
                <h2 class="h5 fw-bold mt-3">Aún no tienes sistemas adquiridos</h2>
                <p class="text-secondary">Sistemas listos para implementar: POS, reservas, tienda online y más.</p>
                <a href="{{ route('systems.index') }}" class="btn btn-warning fw-semibold">Ver sistemas</a>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($services as $service)
                @php
                    $delivery = $service->delivery;
                    $system = $service->product?->softwareSystem;
                @endphp
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-secondary"><i class="bi bi-box-seam me-1"></i>Sistema · {{ $service->qty }} {{ $service->qty === 1 ? 'licencia' : 'licencias' }}</div>
                                    <h2 class="h5 fw-bold mb-0">{{ $service->name }}</h2>
                                </div>
                                <span class="badge {{ $service->status->badge() }}">{{ $service->status->label() }}</span>
                            </div>

                            <div class="small text-secondary mb-3">
                                @if ($delivery?->version)
                                    Versión {{ $delivery->version->version }} ·
                                @endif
                                {{ $service->cycle?->label() ?? 'Pago único' }}
                                @if ($service->cycle && $service->cycle->isRecurring())
                                    · @money($service->price){{ $service->cycle->suffix() }}
                                @endif
                                @if ($service->expires_at)
                                    · Vence: {{ $service->expires_at->format('d/m/Y') }}
                                @endif
                            </div>

                            @if ($delivery)
                                <div class="border rounded p-3 bg-light">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="small fw-semibold"><i class="bi bi-key me-1"></i>Licencia</span>
                                        <span class="badge {{ $delivery->status->badge() }}">{{ $delivery->status->label() }}</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <code class="license-key flex-grow-1">{{ $delivery->license_key }}</code>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" data-copy="{{ $delivery->license_key }}" title="Copiar"><i class="bi bi-clipboard"></i></button>
                                    </div>
                                    <div class="small text-secondary mb-2">
                                        <i class="bi bi-truck me-1"></i>{{ $delivery->delivery_method->label() }}
                                    </div>
                                    @if ($delivery->isDelivered())
                                        @if ($delivery->download_url)
                                            <a href="{{ $delivery->download_url }}" class="btn btn-success btn-sm"><i class="bi bi-download me-1"></i>Descargar instalador</a>
                                        @endif
                                        @if (!empty($delivery->access['url']))
                                            <a href="{{ $delivery->access['url'] }}" class="btn btn-success btn-sm" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right me-1"></i>Acceder al sistema</a>
                                        @endif
                                        @if ($delivery->notes)
                                            <div class="small mt-2">{{ $delivery->notes }}</div>
                                        @endif
                                    @else
                                        <div class="small text-secondary">
                                            <i class="bi bi-hourglass-split me-1"></i>Nuestro equipo está preparando tu entrega ({{ strtolower($delivery->delivery_method->label()) }}). Te avisaremos por correo.
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if ($system)
                                <div class="small text-secondary mt-3">
                                    Soporte: {{ $system->support_months }} meses · Actualizaciones: {{ $system->updates_months }} meses
                                    @if ($system->demo_url)
                                        · <a href="{{ $system->demo_url }}" target="_blank" rel="noopener">Ver demo</a>
                                    @endif
                                </div>
                            @endif
                            @if ($service->order)
                                <div class="small mt-2">Orden: <a href="{{ route('account.orders.show', $service->order->reference) }}" class="font-monospace">{{ $service->order->reference }}</a></div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
