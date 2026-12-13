@extends('layouts.public')

@section('title', 'Orden '.$order->reference.' · HostingStore')

@section('content')
<div class="container py-5" data-page="account-order-show">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Orden <span class="font-monospace">{{ $order->reference }}</span></h1>
            <div class="text-secondary small">{{ $order->created_at->format('d/m/Y H:i') }} · {{ $order->billing_name }}</div>
        </div>
        <span class="badge {{ $order->status->badge() }} fs-6"><i class="bi {{ $order->status->icon() }} me-1"></i>{{ $order->status->label() }}</span>
    </div>
    @include('partials.account-nav')

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="alert alert-danger"><i class="bi bi-x-circle me-1"></i>Esta orden fue cancelada el {{ $order->cancelled_at?->format('d/m/Y H:i') }}.</div>
    @else
        @php
            $steps = [
                ['label' => 'Pedido', 'icon' => 'bi-cart-check'],
                ['label' => 'Pago', 'icon' => 'bi-cash-coin'],
                ['label' => 'Aprovisionamiento', 'icon' => 'bi-gear-wide-connected'],
                ['label' => 'Activo', 'icon' => 'bi-check-circle'],
            ];
            $current = $order->status->step();
        @endphp
        <div class="order-steps mb-4">
            @foreach ($steps as $i => $step)
                @php $n = $i + 1; @endphp
                <div class="order-step {{ $n < $current ? 'is-done' : ($n === $current ? 'is-current' : '') }}">
                    <span class="dot"><i class="bi {{ $n < $current ? 'bi-check-lg' : $step['icon'] }}"></i></span>
                    <span class="lbl">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3">Ítems</h2>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Ítem</th><th>Ciclo / plazo</th><th class="text-end">Precio</th><th class="text-end">Total</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $item->name }}</div>
                                            <div class="small text-secondary">{{ $item->description }}</div>
                                        </td>
                                        <td class="small">
                                            @if ($item->isDomain())
                                                {{ $item->years }} {{ $item->years === 1 ? 'año' : 'años' }}
                                            @else
                                                {{ $item->cycle?->label() }}
                                                @if ($item->qty > 1) · {{ $item->qty }} licencias @endif
                                            @endif
                                        </td>
                                        <td class="text-end small">
                                            @money($item->unit_price)
                                            @if ((float) $item->setup_fee > 0)
                                                <div class="text-secondary">+ @money($item->setup_fee) setup</div>
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold">@money($item->line_total)</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end fw-semibold">@money($order->subtotal)</td></tr>
                                @if ((float) $order->setup_total > 0)
                                    <tr><td colspan="3" class="text-end">Instalación / setup</td><td class="text-end fw-semibold">@money($order->setup_total)</td></tr>
                                @endif
                                <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold fs-5">@money($order->total)</td></tr>
                            </tfoot>
                        </table>
                    </div>
                    @if ($order->notes)
                        <p class="small text-secondary mt-3 mb-0"><strong>Notas:</strong> {{ $order->notes }}</p>
                    @endif
                </div>
            </div>

            @if ($order->services->isNotEmpty())
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Servicios de esta orden</h2>
                        <ul class="list-unstyled mb-0">
                            @foreach ($order->services as $service)
                                <li class="d-flex justify-content-between align-items-center gap-2 py-2 border-bottom">
                                    <div>
                                        <i class="bi {{ $service->kind->icon() }} me-1 text-primary"></i>
                                        <strong>{{ $service->name }}</strong>
                                        <div class="small text-secondary">
                                            {{ $service->kind->label() }}
                                            @if ($service->expires_at) · vence {{ $service->expires_at->format('d/m/Y') }} @endif
                                            @if ($service->delivery) · licencia <code>{{ $service->delivery->license_key }}</code> @endif
                                        </div>
                                    </div>
                                    <span class="badge {{ $service->status->badge() }}">{{ $service->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="small mt-3">
                            Gestionarlos:
                            <a href="{{ route('account.services') }}">Servicios</a> ·
                            <a href="{{ route('account.domains') }}">Dominios</a> ·
                            <a href="{{ route('account.systems') }}">Sistemas</a> ·
                            <a href="{{ route('account.projects') }}">Proyectos</a>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            @php $payment = $order->latestPayment(); @endphp
            @if ($payment)
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h5 fw-bold mb-0">Pago</h2>
                            <span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span>
                        </div>
                        <div class="small mb-1"><i class="bi {{ $payment->method->icon() }} me-1"></i>{{ $payment->method->label() }} · <strong>@money($payment->amount)</strong></div>
                        @if ($payment->confirmed_at)
                            <div class="small text-secondary">Confirmado el {{ $payment->confirmed_at->format('d/m/Y H:i') }}</div>
                        @endif
                        @if ($payment->reference)
                            <div class="small text-secondary">Operación: <code>{{ $payment->reference }}</code>@if ($payment->reported_at) · reportada {{ $payment->reported_at->format('d/m/Y H:i') }} @endif</div>
                        @endif

                        @if ($order->isPending() && $payment->isPending())
                            @php $cfg = $methods[$payment->method->value] ?? []; @endphp
                            <div class="border rounded p-3 bg-light small mt-3">
                                <div class="fw-semibold mb-1">Datos para pagar:</div>
                                @if ($payment->method === \App\Enums\PaymentMethod::Transfer)
                                    @foreach ($cfg['accounts'] ?? [] as $account)
                                        <div><strong>{{ $account['bank'] }}:</strong> {{ $account['number'] }} · CCI {{ $account['cci'] }}</div>
                                    @endforeach
                                @else
                                    <div>Número: <strong>{{ $cfg['phone'] ?? '' }}</strong></div>
                                @endif
                                <div>Titular: {{ config('catalog.payments.holder') }} · Monto: <strong>@money($order->total)</strong></div>
                            </div>

                            <form action="{{ route('account.orders.report-payment', $order->reference) }}" method="POST" class="mt-3">
                                @csrf
                                <label for="reference" class="form-label small fw-semibold">Reportar pago (nº de operación)</label>
                                <input type="text" name="reference" id="reference" value="{{ old('reference') }}" class="form-control form-control-sm mb-2 @error('reference') is-invalid @enderror" placeholder="Ej. 003456789" required>
                                @error('reference')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Comentario (opcional)" maxlength="500">
                                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold"><i class="bi bi-send me-1"></i>Ya pagué, reportar operación</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endif

            @if ($order->isPending())
                <form action="{{ route('account.orders.cancel', $order->reference) }}" method="POST" data-confirm="¿Cancelar la orden {{ $order->reference }}? Esta acción no se puede deshacer.">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle me-1"></i>Cancelar orden</button>
                </form>
            @endif

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-body p-4 small">
                    <h2 class="h6 fw-bold">Facturación</h2>
                    <div>{{ $order->billing_name }}</div>
                    @if ($order->billing_document)<div>Doc: {{ $order->billing_document }}</div>@endif
                    <div>{{ $order->billing_email }}</div>
                    @if ($order->billing_phone)<div>{{ $order->billing_phone }}</div>@endif
                    @if ($order->billing_address)<div>{{ $order->billing_address }}@if ($order->billing_city), {{ $order->billing_city }}@endif</div>@endif
                    <div class="text-secondary mt-2">La boleta/factura se emite al confirmarse el pago.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
