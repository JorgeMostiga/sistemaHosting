@extends('layouts.public')

@section('title', 'Mis servicios · HostingStore')

@section('content')
<div class="container py-5" data-page="account-services">
    <h1 class="h3 fw-bold mb-4">Mis servicios</h1>
    @include('partials.account-nav')

    @if ($services->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <i class="bi bi-hdd-stack display-4 text-secondary"></i>
                <h2 class="h5 fw-bold mt-3">Aún no tienes servicios de infraestructura</h2>
                <p class="text-secondary">Contrata hosting, VPS o un servidor dedicado y aparecerán aquí.</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('hosting.index') }}" class="btn btn-warning fw-semibold">Ver hosting</a>
                    <a href="{{ route('vps.index') }}" class="btn btn-outline-primary">Ver VPS</a>
                    <a href="{{ route('dedicated.index') }}" class="btn btn-outline-primary">Dedicados</a>
                </div>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($services as $service)
                @php $detail = $service->product?->detail(); @endphp
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-secondary"><i class="bi {{ $service->kind->icon() }} me-1"></i>{{ $service->kind->label() }}</div>
                                    <h2 class="h5 fw-bold mb-0">{{ $service->name }}</h2>
                                </div>
                                <span class="badge {{ $service->status->badge() }}">{{ $service->status->label() }}</span>
                            </div>

                            @if ($service->kind === \App\Enums\ServiceKind::Hosting && $detail)
                                <div class="small text-secondary mb-2">
                                    {{ \App\Support\Format::limit($detail->disk_gb, 'GB') }} {{ strtoupper($detail->disk_type) }} ·
                                    {{ $detail->panel }} ·
                                    {{ $detail->email_accounts === null ? 'correos ilimitados' : $detail->email_accounts.' correos' }}
                                </div>
                            @elseif ($service->kind === \App\Enums\ServiceKind::Vps && $detail)
                                <div class="small text-secondary mb-2">
                                    {{ $detail->vcpu }} vCPU · {{ $detail->ram_gb }} GB RAM · {{ $detail->disk_gb }} GB NVMe
                                </div>
                            @elseif ($service->kind === \App\Enums\ServiceKind::Dedicated && $detail)
                                <div class="small text-secondary mb-2">
                                    {{ $detail->cpu_model }} · {{ $detail->ram_gb }} GB RAM · {{ $detail->datacenter }}
                                </div>
                            @endif

                            <div class="small mb-1">
                                @if ($service->cycle)
                                    <strong>@money($service->price)</strong>{{ $service->cycle->suffix() }} · {{ $service->cycle->label() }}
                                @endif
                            </div>
                            <div class="small text-secondary">
                                @if ($service->starts_at)
                                    Inicio: {{ $service->starts_at->format('d/m/Y') }}
                                @else
                                    <i class="bi bi-gear-wide-connected me-1"></i>El equipo técnico está preparando tu servicio.
                                @endif
                                @if ($service->expires_at)
                                    · Vence: <strong class="{{ $service->isExpiringSoon() ? 'text-danger' : '' }}">{{ $service->expires_at->format('d/m/Y') }}</strong>
                                @endif
                            </div>
                            @if ($service->order)
                                <div class="small mt-2">
                                    Orden: <a href="{{ route('account.orders.show', $service->order->reference) }}" class="font-monospace">{{ $service->order->reference }}</a>
                                    @if ($service->product)
                                        · <a href="{{ route('product.show', $service->product->slug) }}">Ver plan</a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
