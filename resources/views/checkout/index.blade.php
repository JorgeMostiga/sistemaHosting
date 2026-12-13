@extends('layouts.public')

@section('title', 'Finalizar compra · HostingStore')

@section('content')
<div class="container py-5" data-page="checkout">
    <h1 class="h3 fw-bold mb-4"><i class="bi bi-bag-check me-2"></i>Finalizar compra</h1>

    @if ($simulated)
        <div class="alert alert-info">
            <i class="bi bi-info-circle me-1"></i><strong>Modo demo:</strong> el pago se confirmará al instante y tus servicios se aprovisionarán automáticamente (<code>PAYMENTS_MODE=simulated</code>).
        </div>
    @endif

    <form action="{{ route('checkout.store') }}" method="POST" data-loading>
        @csrf
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-receipt me-2"></i>Datos de facturación</h2>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="billing_name" class="form-label">Nombre o razón social *</label>
                                <input type="text" name="billing_name" id="billing_name" value="{{ old('billing_name', $user->company ?: $user->name) }}" class="form-control @error('billing_name') is-invalid @enderror" required>
                                @error('billing_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label for="billing_document" class="form-label">DNI / RUC</label>
                                <input type="text" name="billing_document" id="billing_document" value="{{ old('billing_document', $user->document_number) }}" class="form-control">
                            </div>
                            <div class="col-md-7">
                                <label for="billing_email" class="form-label">Correo de facturación *</label>
                                <input type="email" name="billing_email" id="billing_email" value="{{ old('billing_email', $user->email) }}" class="form-control @error('billing_email') is-invalid @enderror" required>
                                @error('billing_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label for="billing_phone" class="form-label">Teléfono</label>
                                <input type="text" name="billing_phone" id="billing_phone" value="{{ old('billing_phone', $user->phone) }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label for="billing_address" class="form-label">Dirección</label>
                                <input type="text" name="billing_address" id="billing_address" value="{{ old('billing_address', $user->address) }}" class="form-control">
                            </div>
                            <div class="col-md-7">
                                <label for="billing_city" class="form-label">Ciudad</label>
                                <input type="text" name="billing_city" id="billing_city" value="{{ old('billing_city', $user->city) }}" class="form-control">
                            </div>
                            <div class="col-md-5">
                                <label for="billing_country" class="form-label">País *</label>
                                <select name="billing_country" id="billing_country" class="form-select">
                                    <option value="PE" @selected(old('billing_country', $user->country) === 'PE')>Perú</option>
                                    <option value="CO" @selected(old('billing_country') === 'CO')>Colombia</option>
                                    <option value="EC" @selected(old('billing_country') === 'EC')>Ecuador</option>
                                    <option value="CL" @selected(old('billing_country') === 'CL')>Chile</option>
                                    <option value="MX" @selected(old('billing_country') === 'MX')>México</option>
                                    <option value="OT" @selected(old('billing_country') === 'OT')>Otro</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3"><i class="bi bi-credit-card me-2"></i>Método de pago</h2>
                        @error('payment_method')<div class="alert alert-danger small">{{ $message }}</div>@enderror

                        @foreach (\App\Enums\PaymentMethod::cases() as $method)
                            @php $cfg = $methods[$method->value] ?? []; @endphp
                            <label class="pay-method d-block border rounded p-3 mb-2 {{ old('payment_method', 'transfer') === $method->value ? 'is-selected' : '' }}">
                                <div class="d-flex align-items-center gap-2">
                                    <input type="radio" name="payment_method" value="{{ $method->value }}" class="form-check-input mt-0" @checked(old('payment_method', 'transfer') === $method->value) required>
                                    <i class="bi {{ $method->icon() }} fs-5 text-primary"></i>
                                    <span class="fw-semibold">{{ $method->label() }}</span>
                                </div>
                                <div class="pay-info small text-secondary mt-2 ms-4">
                                    @if ($method === \App\Enums\PaymentMethod::Transfer)
                                        @foreach ($cfg['accounts'] ?? [] as $account)
                                            <div><strong>{{ $account['bank'] }}:</strong> {{ $account['number'] }} · CCI {{ $account['cci'] }}</div>
                                        @endforeach
                                        <div>Titular: {{ config('catalog.payments.holder') }}</div>
                                    @else
                                        <div>Número: <strong>{{ $cfg['phone'] ?? '' }}</strong> · Titular: {{ config('catalog.payments.holder') }}</div>
                                    @endif
                                    <div class="mt-1">Luego reporta tu nº de operación desde la orden para activar tus servicios.</div>
                                </div>
                            </label>
                        @endforeach

                        <div class="mt-3">
                            <label for="notes" class="form-label small">Notas para el equipo (opcional)</label>
                            <textarea name="notes" id="notes" rows="2" class="form-control" maxlength="1000">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Tu pedido</h2>
                        <ul class="list-unstyled mb-3">
                            @foreach ($lines as $line)
                                <li class="d-flex justify-content-between gap-3 py-2 border-bottom">
                                    <div>
                                        <div class="fw-semibold">{{ $line['name'] }}</div>
                                        <div class="small text-secondary">{{ $line['detail'] }}@if ($line['kind'] === 'product' && $line['qty'] > 1) · {{ $line['qty'] }} licencias @endif</div>
                                        @if ($line['setup'] > 0)
                                            <div class="small text-secondary">+ @money($line['setup']) instalación</div>
                                        @endif
                                    </div>
                                    <div class="fw-bold text-nowrap">@money($line['total'])</div>
                                </li>
                            @endforeach
                        </ul>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span><strong>@money($totals['subtotal'])</strong>
                        </div>
                        @if ($totals['setup'] > 0)
                            <div class="d-flex justify-content-between mb-2">
                                <span>Instalación / setup</span><strong>@money($totals['setup'])</strong>
                            </div>
                        @endif
                        <hr>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold">Total a pagar</span>
                            <span class="plan-price plan-price-sm"><span class="amount">@money($totals['total'])</span></span>
                        </div>

                        <div class="form-check mb-3">
                            <input type="checkbox" name="terms" value="1" id="terms" class="form-check-input @error('terms') is-invalid @enderror" @checked(old('terms'))>
                            <label for="terms" class="form-check-label small">Acepto los términos del servicio y la política de renovación de cada ciclo. *</label>
                            @error('terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                            <i class="bi bi-shield-check me-1"></i>Confirmar pedido · @money($totals['total'])
                        </button>
                        <p class="small text-secondary mt-3 mb-0">
                            Precios en soles (PEN). Las renovaciones se cobran al vencimiento de cada ciclo.
                            <a href="{{ route('cart.index') }}">Volver al carrito</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
