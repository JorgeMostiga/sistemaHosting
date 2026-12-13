{{-- Ficha técnica de paquete de desarrollo web. Variable: $product. --}}
@php $package = $product->webdevPackage; @endphp
@if ($package)
    <ul class="list-group list-group-flush spec-list">
        <li class="list-group-item d-flex justify-content-between"><span>Modalidad</span><strong>{{ $package->isCustom() ? 'A medida (cotización)' : 'Paquete cerrado' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Páginas incluidas</span><strong>{{ $package->pages_included ?? 'A definir' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Tiempo estimado</span><strong>{{ $package->estimated_weeks ? $package->estimated_weeks.' semanas' : 'Según alcance' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Revisiones</span><strong>{{ $package->revisions ?? 'Según etapas' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Soporte post-lanzamiento</span><strong>{{ $package->support_months ? $package->support_months.' meses' : 'Según contrato' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>CMS autogestionable</span><strong>{{ $package->cms_included ? 'Sí' : 'No' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>SEO básico</span><strong>{{ $package->seo_basic ? 'Sí' : 'No' }}</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Hosting bonificado</span><strong>{{ $package->hosting_months ? $package->hosting_months.' meses' : 'No incluye' }}</strong></li>
    </ul>
    @if (! empty($package->tech_stack))
        <div class="mt-3">
            <span class="small text-secondary d-block mb-2">Tecnologías:</span>
            <div class="d-flex flex-wrap gap-2">
                @foreach ($package->tech_stack as $tech)
                    <span class="spec-chip"><i class="bi bi-code-slash me-1"></i>{{ $tech }}</span>
                @endforeach
            </div>
        </div>
    @endif
    @if ($package->scope_notes)
        <div class="alert alert-light border mt-3 mb-0 small">{{ $package->scope_notes }}</div>
    @endif
@endif
