@extends('layouts.admin')

@section('title', 'Orden '.$order->reference.' · Panel admin')
@section('page-title', 'Orden '.$order->reference)

@section('content')
<div data-page="admin-order-show">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="small text-secondary">
            {{ $order->created_at->format('d/m/Y H:i') }} ·
            <strong>{{ $order->user?->name ?? $order->billing_name }}</strong> ({{ $order->billing_email }})
        </div>
        <span class="badge {{ $order->status->badge() }} fs-6"><i class="bi {{ $order->status->icon() }} me-1"></i>{{ $order->status->label() }}</span>
    </div>

    @if ($order->status === \App\Enums\OrderStatus::Cancelled)
        <div class="alert alert-danger"><i class="bi bi-x-circle me-1"></i>Orden cancelada el {{ $order->cancelled_at?->format('d/m/Y H:i') }}.</div>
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
                    <span class="dot"><i class="bi {{ $n < $current ? 'bi-check-lg' : $step['icon'] }} }}"></i></span>
                    <span class="lbl">{{ $step['label'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card admin-card mb-4">
                <div class="card-header"><i class="bi bi-bag me-1"></i>Ítems</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light"><tr><th>Ítem</th><th>Ciclo / plazo</th><th class="text-end">Precio</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold">{{ $item->name }}</div>
                                            <div class="small text-secondary">{{ $item->description }}</div>
                                        </td>
                                        <td class="small">
                                            @if ($item->isDomain())
                                                {{ $item->years }} {{ $item->years === 1 ? 'año' : 'años' }} · {{ $item->meta['action'] ?? 'register' }}
                                            @else
                                                {{ $item->cycle?->label() }}
                                                @if ($item->qty > 1) · {{ $item->qty }} licencias @endif
                                            @endif
                                        </td>
                                        <td class="text-end small">
                                            @money($item->unit_price)
                                            @if ((float) $item->setup_fee > 0)<div class="text-secondary">+ @money($item->setup_fee) setup</div>@endif
                                        </td>
                                        <td class="text-end fw-bold">@money($item->line_total)</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end fw-semibold">@money($order->subtotal)</td></tr>
                                @if ((float) $order->setup_total > 0)
                                    <tr><td colspan="3" class="text-end">Setup</td><td class="text-end fw-semibold">@money($order->setup_total)</td></tr>
                                @endif
                                <tr><td colspan="3" class="text-end fw-bold">Total</td><td class="text-end fw-bold fs-5">@money($order->total)</td></tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            @if ($order->services->isNotEmpty())
                <div class="card admin-card">
                    <div class="card-header"><i class="bi bi-hdd-stack me-1"></i>Servicios de esta orden</div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            @foreach ($order->services as $service)
                                <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                                    <div class="min-w-0">
                                        <i class="bi {{ $service->kind->icon() }} me-1 text-primary"></i>
                                        <a href="{{ route('admin.services.show', $service) }}" class="fw-semibold text-decoration-none">{{ $service->name }}</a>
                                        <div class="small text-secondary">
                                            {{ $service->kind->label() }}
                                            @if ($service->expires_at) · vence {{ $service->expires_at->format('d/m/Y') }} @endif
                                            @if ($service->delivery) · <code>{{ $service->delivery->license_key }}</code> @endif
                                        </div>
                                    </div>
                                    <span class="badge {{ $service->status->badge() }}">{{ $service->status->label() }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            @foreach ($order->payments as $payment)
                <div class="card admin-card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi {{ $payment->method->icon() }} me-1"></i>{{ $payment->method->label() }}</span>
                        <span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span>
                    </div>
                    <div class="card-body small">
                        <div class="fs-5 fw-bold mb-1">@money($payment->amount)</div>
                        @if ($payment->reference)
                            <div>Operación: <code>{{ $payment->reference }}</code></div>
                        @endif
                        @if ($payment->reported_at)
                            <div class="text-secondary">Reportada {{ $payment->reported_at->format('d/m/Y H:i') }}</div>
                        @endif
                        @if ($payment->confirmed_at)
                            <div class="text-secondary">Confirmada {{ $payment->confirmed_at->format('d/m/Y H:i') }}{{ $payment->confirmedBy ? ' por '.$payment->confirmedBy->name : '' }}</div>
                        @endif
                        @if ($payment->notes)
                            <div class="mt-2"><strong>Notas:</strong> {{ $payment->notes }}</div>
                        @endif

                        @if ($order->isPending() && $payment->isPending())
                            <form action="{{ route('admin.orders.confirm-payment', $order->reference) }}" method="POST" class="mt-3" data-confirm="¿Confirmar el pago de {{ $order->reference }} por @money($payment->amount)? Se aprovisionarán los servicios.">
                                @csrf
                                <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Nota de confirmación (opcional)" maxlength="500">
                                <button class="btn btn-success btn-sm w-100 fw-semibold"><i class="bi bi-check-circle me-1"></i>Confirmar pago y aprovisionar</button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach

            @if ($order->isPending())
                <form action="{{ route('admin.orders.cancel', $order->reference) }}" method="POST" class="mb-4" data-confirm="¿Cancelar la orden {{ $order->reference }}? Se devuelve el stock reservado.">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-x-circle me-1"></i>Cancelar orden</button>
                </form>
            @endif

            <div class="card admin-card">
                <div class="card-header"><i class="bi bi-person me-1"></i>Facturación</div>
                <div class="card-body small">
                    <div class="fw-semibold">{{ $order->billing_name }}</div>
                    @if ($order->billing_document)<div>Doc: {{ $order->billing_document }}</div>@endif
                    <div>{{ $order->billing_email }}</div>
                    @if ($order->billing_phone)<div>{{ $order->billing_phone }}</div>@endif
                    @if ($order->billing_address)<div>{{ $order->billing_address }}@if ($order->billing_city), {{ $order->billing_city }}@endif</div>@endif
                    @if ($order->notes)<div class="mt-2"><strong>Notas del cliente:</strong> {{ $order->notes }}</div>@endif
                    @if ($order->user)
                        <hr>
                        <div class="text-secondary">Cuenta: {{ $order->user->email }} ({{ $order->user->role->label() }})</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
