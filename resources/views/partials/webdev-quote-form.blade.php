{{-- Formulario de cotización. Variables: $products (paquetes web), $selectedPackage (nullable). --}}
@php
    $projectTypes = [
        'landing' => 'Landing page',
        'web_corporativa' => 'Web corporativa',
        'tienda_online' => 'Tienda online',
        'sistema_a_medida' => 'Sistema a medida',
        'otro' => 'Otro',
    ];
    $budgets = [
        'hasta_1000' => 'Hasta S/ 1,000',
        '1000_3000' => 'S/ 1,000 – 3,000',
        '3000_8000' => 'S/ 3,000 – 8,000',
        '8000_mas' => 'Más de S/ 8,000',
        'no_definido' => 'Aún no definido',
    ];
    $deadlines = [
        'urgente' => 'Lo antes posible',
        '1_mes' => 'En 1 mes',
        '2_3_meses' => 'En 2–3 meses',
        'flexible' => 'Flexible',
    ];
@endphp
<form action="{{ route('webdev.request.store') }}" method="POST" class="card border-0 shadow-sm" id="cotizacion-form">
    @csrf
    <div class="card-body p-4">
        <h3 class="h5 fw-bold mb-1"><i class="bi bi-chat-square-text text-warning me-1"></i>Cuéntanos tu proyecto</h3>
        <p class="small text-secondary mb-4">Respuesta en menos de 24 horas hábiles con una propuesta técnica y económica. Sin compromiso.</p>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="wd-name">Nombre *</label>
                <input type="text" id="wd-name" name="name" value="{{ old('name') }}" required maxlength="150"
                       class="form-control @error('name') is-invalid @enderror">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="wd-email">Correo *</label>
                <input type="email" id="wd-email" name="email" value="{{ old('email') }}" required maxlength="190"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="wd-phone">Teléfono / WhatsApp</label>
                <input type="text" id="wd-phone" name="phone" value="{{ old('phone') }}" maxlength="30" class="form-control">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="wd-company">Empresa</label>
                <input type="text" id="wd-company" name="company" value="{{ old('company') }}" maxlength="150" class="form-control">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="wd-type">Tipo de proyecto *</label>
                <select id="wd-type" name="project_type" required class="form-select @error('project_type') is-invalid @enderror">
                    <option value="">Elige…</option>
                    @foreach ($projectTypes as $value => $label)
                        <option value="{{ $value }}" @selected(old('project_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('project_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="wd-budget">Presupuesto referencial</label>
                <select id="wd-budget" name="budget_range" class="form-select">
                    <option value="">Elige…</option>
                    @foreach ($budgets as $value => $label)
                        <option value="{{ $value }}" @selected(old('budget_range') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="wd-deadline">Plazo deseado</label>
                <select id="wd-deadline" name="deadline" class="form-select">
                    <option value="">Elige…</option>
                    @foreach ($deadlines as $value => $label)
                        <option value="{{ $value }}" @selected(old('deadline') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label" for="wd-package">Paquete de interés (opcional)</label>
                <select id="wd-package" name="product_id" class="form-select @error('product_id') is-invalid @enderror">
                    <option value="">Ninguno / proyecto a medida</option>
                    @foreach ($products as $package)
                        <option value="{{ $package->id }}" @selected((string) old('product_id', $selectedPackage?->id) === (string) $package->id)>{{ $package->name }}</option>
                    @endforeach
                </select>
                @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="wd-description">Describe tu proyecto *</label>
                <textarea id="wd-description" name="description" rows="5" required minlength="20" maxlength="5000"
                          class="form-control @error('description') is-invalid @enderror"
                          placeholder="¿Qué necesitas? Funcionalidades, referencias, integraciones (pagos, WhatsApp, ERP), usuarios esperados…">{{ old('description') }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">Mínimo 20 caracteres. Mientras más detalle, más precisa la propuesta.</div>
            </div>

            {{-- Honeypot anti-bots: invisible para humanos, los bots lo rellenan. --}}
            <div class="d-none" aria-hidden="true">
                <label for="wd-website">Website</label>
                <input type="text" id="wd-website" name="website" value="" tabindex="-1" autocomplete="off">
            </div>

            <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                <button type="submit" class="btn btn-warning btn-lg fw-semibold px-4">
                    <i class="bi bi-send me-1"></i>Enviar solicitud
                </button>
                <span class="small text-secondary">Al enviar aceptas que un asesor te contacte. No compartimos tus datos.</span>
            </div>
        </div>
    </div>
</form>
