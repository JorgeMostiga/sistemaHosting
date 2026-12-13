@extends('layouts.public')

@section('title', 'Hosting web en Perú · Planes compartidos, WordPress y correo · HostingStore')
@section('meta_description', 'Compara planes de hosting compartido, WordPress gestionado y correo profesional: SSD/NVMe, SSL gratis, cPanel y backups diarios. Precios en soles.')

@section('content')
<section class="hs-page-head" data-page="hosting">
    <div class="container py-5">
        <span class="hs-overline text-warning">Alojamiento web</span>
        <h1 class="h2 fw-bold text-white mb-2">Planes de Hosting</h1>
        <p class="text-white-50 mb-0">Compartido, WordPress y correo profesional. SSL gratis, backups diarios y migración asistida en todos los planes.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        @include('partials.compare.hosting', ['products' => $products])

        <div class="row g-4 mt-4">
            <div class="col-md-4">
                <div class="d-flex gap-3">
                    <i class="bi bi-shield-check fs-3 text-primary"></i>
                    <div>
                        <h2 class="h6 fw-bold mb-1">SSL gratis e ilimitado</h2>
                        <p class="small text-secondary mb-0">Certificados automáticos para todos tus dominios y subdominios.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-3">
                    <i class="bi bi-arrow-repeat fs-3 text-primary"></i>
                    <div>
                        <h2 class="h6 fw-bold mb-1">Migración gratuita</h2>
                        <p class="small text-secondary mb-0">Movemos tu web desde otro proveedor sin costo y sin downtime.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="d-flex gap-3">
                    <i class="bi bi-headset fs-3 text-primary"></i>
                    <div>
                        <h2 class="h6 fw-bold mb-1">Soporte en español</h2>
                        <p class="small text-secondary mb-0">WhatsApp y tickets con tiempo de respuesta prioritario.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
