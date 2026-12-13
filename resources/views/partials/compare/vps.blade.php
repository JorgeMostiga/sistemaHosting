{{-- Comparativa de VPS. Variable: $products. --}}
@php
    $rows = [
        'vCPU' => fn ($p) => $p->vpsPlan?->vcpu ?? '—',
        'RAM' => fn ($p) => $p->vpsPlan ? \App\Support\Format::limit($p->vpsPlan->ram_gb, 'GB') : '—',
        'Disco' => fn ($p) => $p->vpsPlan
            ? \App\Support\Format::limit($p->vpsPlan->disk_gb, 'GB').' '.strtoupper((string) $p->vpsPlan->disk_type)
            : '—',
        'Transferencia' => fn ($p) => $p->vpsPlan ? \App\Support\Format::limit($p->vpsPlan->bandwidth_tb, 'TB') : '—',
        'IPv4 dedicadas' => fn ($p) => $p->vpsPlan?->ipv4_addresses ?? '—',
        'Virtualización' => fn ($p) => $p->vpsPlan?->virtualization ?? '—',
        'Sistemas operativos' => fn ($p) => implode(', ', $p->vpsPlan?->os_options ?? []) ?: '—',
        'Acceso root' => fn ($p) => $p->vpsPlan?->root_access ? 'Sí' : 'No',
        'Administración' => fn ($p) => $p->vpsPlan?->managed ? 'Incluida' : 'Autogestionado',
        'Ubicación' => fn ($p) => $p->vpsPlan?->location ?? '—',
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
                        <th style="min-width:190px">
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
