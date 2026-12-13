{{-- Celda de precio con toggle mensual/anual. Variable: $product. --}}
@php
    $m = $product->priceFor(\App\Enums\BillingCycle::Monthly);
    $a = $product->priceFor(\App\Enums\BillingCycle::Annual);
    $savings = ($m && $a && (float) $m->price > 0)
        ? (int) round((1 - (float) $a->price / ((float) $m->price * 12)) * 100)
        : 0;
@endphp
<span class="plan-price" data-price
      data-monthly="{{ \App\Support\Format::money($m?->price) }}"
      data-annual="{{ \App\Support\Format::money($a?->price) }}">
    <span class="amount">@money($m?->price ?? $a?->price)</span><span class="suffix">{{ $m ? '/mes' : '/año' }}</span>
</span>
@if ($savings > 0)
    <div class="small text-success fw-semibold" data-savings data-monthly="" data-annual="Ahorra {{ $savings }}%"></div>
@endif
