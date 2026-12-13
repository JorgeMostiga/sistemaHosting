{{-- Comparativa de servidores dedicados. Variable: $products. --}}
@php
    $rows = [
        'CPU' => fn ($p) => $p->dedicatedServer?->cpu_model ?? '—',
        'Núcleos / hilos' => fn ($p) => $p->dedicatedServer ? $p->dedicatedServer->cpu_cores.' / '.$p->dedicatedServer->cpu_threads : '—',
        'RAM' => fn ($p) => $p->dedicatedServer ? $p->dedicatedServer->ram_gb.' GB '.$p->dedicatedServer->ram_type : '—',
        'Almacenamiento' => function ($p) {
            $parts = [];
            foreach ($p->dedicatedServer?->storage ?? [] as $disk) {
                $parts[] = ($disk['count'] ?? 1).'× '.\App\Support\Format::limit($disk['size_gb'] ?? null, 'GB').' '.strtoupper((string) ($disk['type'] ?? ''));
            }
            return $parts === [] ? '—' : implode(' + ', $parts);
        },
        'RAID' => fn ($p) => $p->dedicatedServer?->raid ?? '—',
        'Uplink' => fn ($p) => $p->dedicatedServer
            ? ($p->dedicatedServer->uplink_mbps >= 1000
                ? rtrim(rtrim(number_format($p->dedicatedServer->uplink_mbps / 1000, 1), '0'), '.').' Gbps'
                : $p->dedicatedServer->uplink_mbps.' Mbps')
            : '—',
        'Tráfico' => fn ($p) => $p->dedicatedServer?->traffic_tb === null ? 'Sin medir' : \App\Support\Format::limit($p->dedicatedServer->traffic_tb, 'TB'),
        'IPv4 dedicadas' => fn ($p) => $p->dedicatedServer?->ipv4_addresses ?? '—',
        'Datacenter' => fn ($p) => $p->dedicatedServer?->datacenter ?? '—',
        'Entrega estimada' => fn ($p) => $p->dedicatedServer ? $p->dedicatedServer->setup_days.' días hábiles' : '—',
        'Stock' => fn ($p) => $p->dedicatedServer?->stock === null ? 'Bajo pedido' : $p->dedicatedServer->stock.' unidades',
        'Administración' => fn ($p) => $p->dedicatedServer?->managed ? 'Incluida' : 'Opcional',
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
                        <th style="min-width:230px">
                            <div class="fw-bold">{{ $p->name }}</div>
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
