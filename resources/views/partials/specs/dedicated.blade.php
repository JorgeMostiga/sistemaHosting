{{-- Ficha técnica de servidor dedicado. Variable: $product. --}}
@php
    $server = $product->dedicatedServer;
    $storageParts = [];
    foreach ($server?->storage ?? [] as $disk) {
        $storageParts[] = ($disk['count'] ?? 1).'× '.\App\Support\Format::limit($disk['size_gb'] ?? null, 'GB').' '.strtoupper((string) ($disk['type'] ?? ''));
    }
@endphp
@if ($server)
    <ul class="list-group list-group-flush spec-list">
        <li class="list-group-item d-flex justify-content-between"><span>CPU</span><strong>{{ $server->cpu_model }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Núcleos / hilos</span><strong>{{ $server->cpu_cores }} / {{ $server->cpu_threads }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>RAM</span><strong>{{ $server->ram_gb }} GB {{ $server->ram_type }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Almacenamiento</span><strong>{{ implode(' + ', $storageParts) ?: '—' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>RAID</span><strong>{{ $server->raid ?? '—' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Uplink</span><strong>{{ $server->uplink_mbps >= 1000 ? rtrim(rtrim(number_format($server->uplink_mbps / 1000, 1), '0'), '.').' Gbps' : $server->uplink_mbps.' Mbps' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Tráfico</span><strong>{{ $server->traffic_tb === null ? 'Sin medir' : \App\Support\Format::limit($server->traffic_tb, 'TB') }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>IPv4 dedicadas</span><strong>{{ $server->ipv4_addresses }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Datacenter</span><strong>{{ $server->datacenter }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Entrega estimada</span><strong>{{ $server->setup_days }} días hábiles</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Stock</span><strong>{{ $server->stock === null ? 'Bajo pedido' : $server->stock.' unidades' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Administración</span><strong>{{ $server->managed ? 'Incluida' : 'Opcional' }}</strong></li>
    </ul>
@endif
