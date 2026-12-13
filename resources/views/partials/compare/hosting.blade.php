{{-- Comparativa de hosting. Variable: $products. --}}
@php
    $rows = [
        'Disco' => fn ($p) => $p->hostingPlan
            ? \App\Support\Format::limit($p->hostingPlan->disk_gb, 'GB').' '.strtoupper((string) $p->hostingPlan->disk_type)
            : '—',
        'Transferencia' => fn ($p) => $p->hostingPlan ? \App\Support\Format::limit($p->hostingPlan->bandwidth_gb, 'GB') : '—',
        'Cuentas de correo' => fn ($p) => $p->hostingPlan ? \App\Support\Format::limit($p->hostingPlan->email_accounts) : '—',
        'Bases de datos' => fn ($p) => $p->hostingPlan ? \App\Support\Format::limit($p->hostingPlan->databases) : '—',
        'Dominios adicionales' => fn ($p) => $p->hostingPlan ? \App\Support\Format::limit($p->hostingPlan->addon_domains) : '—',
        'Subdominios' => fn ($p) => $p->hostingPlan ? \App\Support\Format::limit($p->hostingPlan->subdomains) : '—',
        'SSL gratis' => fn ($p) => $p->hostingPlan?->ssl_included ? 'Sí' : 'No',
        'Panel' => fn ($p) => $p->hostingPlan?->panel ?? '—',
        'Backups' => fn ($p) => match ($p->hostingPlan?->backup_frequency) {
            'daily' => 'Diarios',
            'weekly' => 'Semanales',
            null => '—',
            default => ucfirst((string) $p->hostingPlan->backup_frequency),
        },
        'Ubicación' => fn ($p) => $p->hostingPlan?->location ?? '—',
    ];
@endphp
<div data-price-scope>
    <div class="d-flex justify-content-end mb-3">@include('partials.compare.toggle')</div>
    <div class="table-responsive">
        <table class="table compare-table align-middle text-center mb-0">
            <thead>
                <tr>
                    <th class="text-start" style="min-width:170px">Característica</th>
                    @foreach ($products as $p)
                        <th style="min-width:180px">
                            <div class="fw-bold">{{ $p->name }}</div>
                            <div class="small text-secondary fw-normal">{{ $p->category?->name }}</div>
                            @if ($p->badge)<span class="badge text-bg-warning mt-1">{{ $p->badge }}</span>@endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr class="table-light">
                    <th class="text-start">Precio</th>
                    @foreach ($products as $p)
                        <td>@include('partials.compare.price-cell', ['product' => $p])</td>
                    @endforeach
                </tr>
                @foreach ($rows as $label => $resolver)
                    <tr>
                        <th class="text-start fw-normal">{{ $label }}</th>
                        @foreach ($products as $p)
                            <td>{{ $resolver($p) }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr>
                    <th></th>
                    @foreach ($products as $p)
                        <td><a href="{{ route('product.show', $p->slug) }}" class="btn btn-primary btn-sm px-3">Contratar</a></td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>
</div>
