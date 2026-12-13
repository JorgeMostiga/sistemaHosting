{{-- Resultados del buscador. Variable: $search (array de DomainAvailability::search). --}}
@if (empty($search['results']))
    <div class="alert alert-warning mb-0">No hay extensiones activas para buscar. Revisa el catálogo de TLDs.</div>
@else
    @php $liveMode = in_array($search['mode'] ?? '', ['rdap', 'api'], true); @endphp
    <div class="d-grid gap-2">
        @foreach ($search['results'] as $row)
            <div class="domain-row {{ $row['available'] ? 'is-available' : 'is-taken' }}">
                <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                    <i class="bi {{ $row['available'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }} fs-4"></i>
                    <div class="min-w-0">
                        <div class="fw-bold font-monospace text-truncate">
                            {{ $row['domain'] }}
                            @if ($liveMode)
                                @if (!empty($row['verified']))
                                    <i class="bi bi-patch-check-fill text-primary ms-1" title="Verificado en vivo contra el registro oficial ({{ strtoupper($row['source'] ?? '') }})"></i>
                                @else
                                    <span class="badge text-bg-secondary ms-1" title="El registro no pudo consultarse; resultado referencial">estimado</span>
                                @endif
                            @endif
                        </div>
                        <div class="small text-secondary">
                            @if ($row['available'])
                                Disponible · renueva a {{ $row['renew_formatted'] }}/año
                            @else
                                No disponible para registro · puedes transferirlo
                                @if (!empty($row['expires_at']))
                                    · expira el {{ \Illuminate\Support\Carbon::parse($row['expires_at'])->format('d/m/Y') }}
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
                <div class="text-end">
                    @if ($row['available'])
                        <div class="fw-bold fs-5 text-primary">
                            {{ $row['register_formatted'] }}<small class="fw-normal text-secondary">/1er año</small>
                        </div>
                        @if ($row['promo'])
                            <div class="small"><s class="text-secondary">{{ $row['register_original_formatted'] }}</s>
                                <span class="badge text-bg-warning">Promo</span></div>
                        @endif
                    @else
                        <div class="fw-semibold text-secondary">{{ $row['transfer_formatted'] }}<small class="fw-normal">/transfer</small></div>
                    @endif
                </div>
                <form action="{{ route('cart.add') }}" method="POST" data-cart-form data-added-label="Agregado" class="ms-2">
                    @csrf
                    <input type="hidden" name="kind" value="domain">
                    <input type="hidden" name="label" value="{{ $row['label'] }}">
                    <input type="hidden" name="tld" value="{{ $row['tld'] }}">
                    <input type="hidden" name="action" value="{{ $row['available'] ? 'register' : 'transfer' }}">
                    <input type="hidden" name="years" value="1">
                    <button type="submit" class="btn {{ $row['available'] ? 'btn-success' : 'btn-outline-secondary' }} btn-sm px-3">
                        <i class="bi {{ $row['available'] ? 'bi-cart-plus' : 'bi-arrow-left-right' }} me-1"></i>{{ $row['available'] ? 'Agregar' : 'Transferir' }}
                    </button>
                </form>
            </div>
        @endforeach
    </div>
    @if (($search['mode'] ?? '') === 'simulated')
        <p class="small text-secondary mt-2 mb-0">
            <i class="bi bi-info-circle me-1"></i>Disponibilidad simulada para la demo (configurable con <code>DOMAIN_CHECK_MODE</code>; en modo <code>rdap</code> se consulta en vivo a los registros oficiales).
        </p>
    @elseif ($liveMode)
        <p class="small text-secondary mt-2 mb-0">
            <i class="bi bi-patch-check me-1"></i>Consulta en vivo a los registros oficiales (RDAP/WHOIS). El registro del dominio se gestiona al procesar la orden.
        </p>
    @endif
@endif
