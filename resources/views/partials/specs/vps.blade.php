{{-- Ficha técnica de VPS. Variable: $product. --}}
@php $plan = $product->vpsPlan; @endphp
@if ($plan)
    <ul class="list-group list-group-flush spec-list">
        <li class="list-group-item d-flex justify-content-between"><span>vCPU</span><strong>{{ $plan->vcpu }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>RAM</span><strong>{{ \App\Support\Format::limit($plan->ram_gb, 'GB') }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Disco</span><strong>{{ \App\Support\Format::limit($plan->disk_gb, 'GB') }} {{ strtoupper((string) $plan->disk_type) }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Transferencia</span><strong>{{ \App\Support\Format::limit($plan->bandwidth_tb, 'TB') }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>IPv4 dedicadas</span><strong>{{ $plan->ipv4_addresses }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Virtualización</span><strong>{{ $plan->virtualization }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Acceso root</span><strong>{{ $plan->root_access ? 'Sí' : 'No' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Administración</span><strong>{{ $plan->managed ? 'Incluida' : 'Autogestionado' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Ubicación</span><strong>{{ $plan->location }}</strong></li>
    </ul>
    <div class="mt-3">
        <span class="small text-secondary d-block mb-2">Sistemas operativos disponibles:</span>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($plan->os_options ?? [] as $os)
                <span class="spec-chip"><i class="bi bi-terminal me-1"></i>{{ $os }}</span>
            @endforeach
        </div>
    </div>
@endif
