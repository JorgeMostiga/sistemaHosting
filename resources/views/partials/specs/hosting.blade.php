{{-- Ficha técnica de hosting. Variable: $product. --}}
@php $plan = $product->hostingPlan; @endphp
@if ($plan)
    <ul class="list-group list-group-flush spec-list">
        <li class="list-group-item d-flex justify-content-between"><span>Disco</span><strong>{{ \App\Support\Format::limit($plan->disk_gb, 'GB') }} {{ strtoupper((string) $plan->disk_type) }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Transferencia</span><strong>{{ \App\Support\Format::limit($plan->bandwidth_gb, 'GB') }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Cuentas de correo</span><strong>{{ \App\Support\Format::limit($plan->email_accounts) }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Bases de datos</span><strong>{{ \App\Support\Format::limit($plan->databases) }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Dominios adicionales</span><strong>{{ \App\Support\Format::limit($plan->addon_domains) }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Subdominios</span><strong>{{ \App\Support\Format::limit($plan->subdomains) }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>SSL gratis</span><strong>{{ $plan->ssl_included ? 'Sí' : 'No' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Panel</span><strong>{{ $plan->panel }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Backups</span><strong>{{ match ($plan->backup_frequency) { 'daily' => 'Diarios', 'weekly' => 'Semanales', null => '—', default => ucfirst((string) $plan->backup_frequency) } }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Ubicación</span><strong>{{ $plan->location }}</strong></li>
    </ul>
@endif
