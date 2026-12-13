@extends('layouts.public')

@section('title', 'VPS en Perú · Servidores virtuales KVM con NVMe · HostingStore')
@section('meta_description', 'VPS Linux y Windows con acceso root, disco NVMe, Anti-DDoS y escalado flexible. Compara vCPU, RAM y transferencia. Precios en soles.')

@section('content')
<section class="hs-page-head" data-page="vps">
    <div class="container py-5">
        <span class="hs-overline text-warning">Servidores virtuales</span>
        <h1 class="h2 fw-bold text-white mb-2">VPS Cloud</h1>
        <p class="text-white-50 mb-0">KVM con disco NVMe, acceso root completo y Anti-DDoS incluido. Linux y Windows Server.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        @include('partials.compare.vps', ['products' => $products])

        <div class="row g-4 mt-4">
            <div class="col-md-4">
                <div class="d-flex gap-3">
                    <i class="bi bi-lightning-charge fs-3 text-primary"></i>
                    <div>
                        <h2 class="h6 fw-bold mb-1">Aprovisionamiento rápido</h2>
                        <p class="small text-secondary mb-0">Tu VPS queda listo en minutos tras confirmar el pago.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-3">
                    <i class="bi bi-camera fs-3 text-primary"></i>
                    <div>
                        <h2 class="h6 fw-bold mb-1">Snapshots y reinstalación</h2>
                        <p class="small text-secondary mb-0">Reinstala el SO o restaura snapshots desde el panel.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-3">
                    <i class="bi bi-graph-up-arrow fs-3 text-primary"></i>
                    <div>
                        <h2 class="h6 fw-bold mb-1">Escalado sin reinstalar</h2>
                        <p class="small text-secondary mb-0">Sube de plan conservando tus datos e IP.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
