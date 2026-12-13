@extends('layouts.public')

@section('title', 'Dominios en Perú · Registro, renovación y transferencia · HostingStore')
@section('meta_description', 'Busca y registra tu dominio .pe, .com, .store y más. Precios por año en soles, renovación transparente y transferencia asistida.')

@section('content')
<section class="hs-page-head" data-page="domains">
    <div class="container py-5">
        <span class="hs-overline text-warning">Dominios</span>
        <h1 class="h2 fw-bold text-white mb-2">Encuentra el dominio perfecto</h1>
        <p class="text-white-50 mb-4">Escribe el nombre de tu marca y compara extensiones al instante.</p>

        @if (! empty($error))
            <div class="alert alert-danger">{{ $error }}</div>
        @endif

        @include('partials.domain-search', [
            'tlds' => $tlds,
            'q' => old('q', $q),
            'search' => $search,
            'selectedTld' => $selectedTld,
        ])
    </div>
</section>

<section class="py-5">
    <div class="container">
        <h2 class="h4 fw-bold mb-4">Precios por extensión</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Extensión</th>
                        <th>Registro (1er año)</th>
                        <th>Renovación / año</th>
                        <th>Transferencia</th>
                        <th>Años</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tlds as $tld)
                        <tr>
                            <td>
                                <strong>.{{ $tld->tld }}</strong>
                                @if ($tld->is_featured)<span class="badge text-bg-warning ms-1">Popular</span>@endif
                            </td>
                            <td>
                                <strong class="text-primary">@money($tld->effectiveRegisterPrice())</strong>
                                @if ($tld->hasActivePromo())
                                    <s class="small text-secondary ms-1">@money($tld->register_price)</s>
                                    <span class="badge text-bg-warning ms-1">Promo</span>
                                @endif
                            </td>
                            <td>@money($tld->renew_price)</td>
                            <td>@money($tld->transfer_price)</td>
                            <td class="small text-secondary">{{ $tld->min_years }}–{{ $tld->max_years }}</td>
                            <td>
                                <button type="button" class="btn btn-outline-primary btn-sm" data-tld-pick="{{ $tld->tld }}">
                                    <i class="bi bi-search me-1"></i>Buscar
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="row g-4 mt-4">
            <div class="col-md-4">
                <div class="card h-100 border-0 bg-white shadow-sm">
                    <div class="card-body p-4">
                        <i class="bi bi-globe2 fs-3 text-primary"></i>
                        <h3 class="h6 fw-bold mt-2">Registro nuevo</h3>
                        <p class="small text-secondary mb-0">Tu dominio queda a tu nombre, con DNS gestionables y renovación transparente. El precio promo aplica solo el primer año.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 bg-white shadow-sm">
                    <div class="card-body p-4">
                        <i class="bi bi-arrow-left-right fs-3 text-primary"></i>
                        <h3 class="h6 fw-bold mt-2">Transferencia asistida</h3>
                        <p class="small text-secondary mb-0">¿Tu dominio está en otro proveedor? Lo transferimos sin perder correo ni web, y sumas un año de vigencia.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card h-100 border-0 bg-white shadow-sm">
                    <div class="card-body p-4">
                        <i class="bi bi-flag fs-3 text-primary"></i>
                        <h3 class="h6 fw-bold mt-2">Dominios .pe</h3>
                        <p class="small text-secondary mb-0">Ideal para negocios peruanos: mejor posicionamiento local y confianza. Registro y renovación en soles.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
