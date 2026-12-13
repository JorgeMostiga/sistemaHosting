{{-- Ficha técnica de sistema listo. Variable: $product. --}}
@php $system = $product->softwareSystem; @endphp
@if ($system)
    <ul class="list-group list-group-flush spec-list">
        <li class="list-group-item d-flex justify-content-between"><span>Versión actual</span><strong>v{{ $system->current_version }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Licencia</span><strong>{{ $system->license_model->label() }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Alcance de licencia</span><strong>{{ $system->license_scope->label() }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Entrega</span><strong>{{ $system->delivery->label() }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Instalación incluida</span><strong>{{ $system->installation_included ? 'Sí' : 'No' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Soporte</span><strong>{{ $system->support_months }} meses</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Actualizaciones</span><strong>{{ $system->updates_months }} meses</strong></li>
    </ul>

    @if (! empty($system->modules))
        <div class="mt-3">
            <span class="small text-secondary d-block mb-2">Módulos incluidos:</span>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($system->modules as $module)
                    <span class="spec-chip"><i class="bi bi-box me-1"></i>{{ $module }}</span>
                @endforeach
            </div>
        </div>
    @endif

    @if (! empty($system->requirements))
        <div class="mt-3">
            <span class="small text-secondary d-block mb-2">Requisitos:</span>
            <ul class="small text-secondary mb-0">
                @foreach ($system->requirements as $key => $value)
                    <li><strong>{{ ucfirst((string) $key) }}:</strong> {{ $value }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($system->demo_url)
        <a href="{{ $system->demo_url }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm mt-3">
            <i class="bi bi-play-circle me-1"></i>Probar demo en vivo
        </a>
    @endif
@endif
