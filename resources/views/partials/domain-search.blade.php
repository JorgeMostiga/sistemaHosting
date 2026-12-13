{{-- Buscador de dominios. Variables: $tlds, $q (opcional), $search (opcional), $selectedTld (opcional). --}}
<form action="{{ route('domains.search') }}" method="GET" class="domain-search row g-2" data-domain-form>
    <div class="col-12 col-md">
        <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control form-control-lg"
               placeholder="Escribe tu dominio, ej. minegocio" autocomplete="off" required maxlength="100"
               aria-label="Dominio a buscar">
    </div>
    <div class="col-6 col-md-auto">
        <select name="tld" class="form-select form-select-lg" aria-label="Extensión">
            @foreach ($tlds as $tldOption)
                <option value="{{ $tldOption->tld }}" @selected(($selectedTld ?? 'com') === $tldOption->tld)>.{{ $tldOption->tld }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-auto">
        <button type="submit" class="btn btn-warning btn-lg fw-semibold w-100 px-4">
            <i class="bi bi-search me-1"></i>Buscar
        </button>
    </div>
</form>
<div id="domain-results" class="mt-3" data-cart-action="{{ route('cart.add') }}">
    @isset($search)
        @include('partials.domain-results', ['search' => $search])
    @endisset
</div>
