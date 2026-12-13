@extends('layouts.public')

@section('title', 'Tu carrito · HostingStore')

@section('content')
<div class="container py-5" data-page="cart">
    <h1 class="h3 fw-bold mb-4"><i class="bi bi-cart3 me-2"></i>Tu carrito</h1>

    @if (empty($lines))
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <i class="bi bi-cart-x display-4 text-secondary"></i>
                <h2 class="h5 fw-bold mt-3">Tu carrito está vacío</h2>
                <p class="text-secondary">Empieza por tu dominio o elige un plan de hosting.</p>
                <div class="d-flex justify-content-center gap-2">
                    <a href="{{ route('domains.index') }}" class="btn btn-warning fw-semibold"><i class="bi bi-search me-1"></i>Buscar dominio</a>
                    <a href="{{ route('hosting.index') }}" class="btn btn-outline-primary">Ver hosting</a>
                </div>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="table-responsive bg-white rounded shadow-sm">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Ítem</th>
                                <th>Precio</th>
                                <th style="min-width:190px">Ciclo / plazo</th>
                                <th class="text-end">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lines as $line)
                                <tr>
                                    <td>
                                        <a href="{{ $line['url'] }}" class="fw-bold text-decoration-none">{{ $line['name'] }}</a>
                                        <div class="small text-secondary">{{ $line['detail'] }}</div>
                                        @if ($line['renewal'] !== null)
                                            <div class="small text-secondary">Renueva: @money($line['renewal']){{ $line['kind'] === 'domain' ? '/año' : $line['cycle']->suffix() }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @money($line['unit'])<small class="text-secondary">{{ $line['kind'] === 'domain' ? '/año' : $line['cycle']->suffix() }}</small>
                                        @if ($line['setup'] > 0)
                                            <div class="small text-secondary">+ @money($line['setup']) instalación</div>
                                        @endif
                                    </td>
                                    <td>
                                        <form action="{{ route('cart.update') }}" method="POST" data-cart-form data-reload class="d-flex gap-2 align-items-center">
                                            @csrf
                                            <input type="hidden" name="key" value="{{ $line['key'] }}">
                                            @if ($line['kind'] === 'domain')
                                                <select name="years" class="form-select form-select-sm" style="max-width:110px" aria-label="Años">
                                                    @for ($y = $line['tld']->min_years; $y <= $line['tld']->max_years; $y++)
                                                        <option value="{{ $y }}" @selected($y === $line['years'])>{{ $y }} {{ $y === 1 ? 'año' : 'años' }}</option>
                                                    @endfor
                                                </select>
                                            @else
                                                @if (count($line['cycles']) > 1)
                                                    <select name="cycle" class="form-select form-select-sm" style="max-width:130px" aria-label="Ciclo">
                                                        @foreach ($line['cycles'] as $cycleOption)
                                                            <option value="{{ $cycleOption->value }}" @selected($cycleOption === $line['cycle'])>{{ $cycleOption->label() }}</option>
                                                        @endforeach
                                                    </select>
                                                @endif
                                                @if ($line['product']->type === \App\Enums\ProductType::Systems)
                                                    <select name="qty" class="form-select form-select-sm" style="max-width:80px" aria-label="Cantidad">
                                                        @for ($i = 1; $i <= 10; $i++)
                                                            <option value="{{ $i }}" @selected($i === $line['qty'])>{{ $i }}</option>
                                                        @endfor
                                                    </select>
                                                @endif
                                            @endif
                                            <button type="submit" class="btn btn-outline-secondary btn-sm" title="Actualizar"><i class="bi bi-arrow-repeat"></i></button>
                                        </form>
                                    </td>
                                    <td class="text-end fw-bold">@money($line['total'])</td>
                                    <td class="text-end">
                                        <form action="{{ route('cart.remove') }}" method="POST" data-cart-form data-reload>
                                            @csrf
                                            <input type="hidden" name="key" value="{{ $line['key'] }}">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Quitar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between mt-3">
                    <a href="{{ route('hosting.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Seguir comprando</a>
                    <form action="{{ route('cart.clear') }}" method="POST" data-cart-form data-reload>
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Vaciar carrito</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Resumen</h2>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal ({{ $totals['count'] }} {{ $totals['count'] === 1 ? 'ítem' : 'ítems' }})</span>
                            <strong>@money($totals['subtotal'])</strong>
                        </div>
                        @if ($totals['setup'] > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span>Instalación / setup</span>
                                <strong>@money($totals['setup'])</strong>
                            </div>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Total inicial</span>
                            <span class="plan-price plan-price-sm"><span class="amount">@money($totals['total'])</span></span>
                        </div>
                        <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-lg w-100 fw-semibold">
                            <i class="bi bi-bag-check me-1"></i>Finalizar compra
                        </a>
                        @guest
                            <p class="small text-secondary mt-2 mb-0"><i class="bi bi-person me-1"></i>Te pediremos ingresar o crear una cuenta (30 segundos) para completar el pedido.</p>
                        @endguest
                        <p class="small text-secondary mt-3 mb-0">Precios en soles (PEN). Las renovaciones se cobran al vencimiento de cada ciclo.</p>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
