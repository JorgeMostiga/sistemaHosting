@extends('layouts.admin')

@section('title', ($product ? 'Editar' : 'Nuevo').' producto · Panel admin')
@section('page-title', $product ? 'Editar · '.$product->name : 'Nuevo producto')

@section('content')
@php
    $isEdit = $product !== null;
    $currentType = old('type', $product?->type?->value ?? 'hosting');
    $linesOf = function (string $key, $default = []) {
        $value = old('detail.'.$key, $default);
        return is_array($value) ? implode("\n", $value) : (string) $value;
    };
    $storageText = collect(old('detail.storage', $detail?->storage ?? []))
        ->map(fn ($d) => ($d['type'] ?? 'nvme').'|'.($d['size_gb'] ?? '').'|'.($d['count'] ?? 1))
        ->implode("\n");
@endphp
<div data-page="admin-product-form">
    <form action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}" method="POST" data-loading>
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card admin-card mb-4">
                    <div class="card-header"><i class="bi bi-box-seam me-1"></i>Datos generales</div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Tipo *</label>
                                @if ($isEdit)
                                    <input type="hidden" name="type" value="{{ $product->type->value }}">
                                    <select class="form-select" disabled>
                                        <option>{{ $product->type->label() }}</option>
                                    </select>
                                    <div class="admin-help">El tipo no se puede cambiar (la ficha técnica depende de él).</div>
                                @else
                                    <select name="type" id="product-type" class="form-select" required>
                                        @foreach ($types as $t)
                                            @if ($t !== \App\Enums\ProductType::Domains)
                                                <option value="{{ $t->value }}" @selected($currentType === $t->value)>{{ $t->label() }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <div class="admin-help">Los dominios se gestionan en «Dominios / TLDs».</div>
                                @endif
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Categoría *</label>
                                <select name="category_id" id="product-category" class="form-select @error('category_id') is-invalid @enderror" required>
                                    <option value="">Elige una categoría…</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" data-type="{{ $category->type->value }}" @selected((int) old('category_id', $product?->category_id) === $category->id)>
                                            {{ $category->name }}{{ $category->is_active ? '' : ' (inactiva)' }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fw-semibold">Nombre *</label>
                                <input type="text" name="name" value="{{ old('name', $product?->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="150" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Slug</label>
                                <input type="text" name="slug" value="{{ old('slug', $product?->slug) }}" class="form-control font-monospace @error('slug') is-invalid @enderror" maxlength="170" placeholder="se genera del nombre">
                                @error('slug')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Resumen comercial</label>
                                <input type="text" name="summary" value="{{ old('summary', $product?->summary) }}" class="form-control" maxlength="500" placeholder="Una frase que venda el plan…">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold">Descripción</label>
                                <textarea name="description" rows="3" class="form-control" maxlength="5000">{{ old('description', $product?->description) }}</textarea>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label fw-semibold">Características destacadas</label>
                                <textarea name="features_text" rows="5" class="form-control" placeholder="Una por línea:&#10;SSL gratis incluido&#10;Backups diarios&#10;Soporte 24/7">{{ old('features_text', implode("\n", $product?->features ?? [])) }}</textarea>
                                <div class="admin-help">Una característica por línea (máx. 20).</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Badge</label>
                                <input type="text" name="badge" value="{{ old('badge', $product?->badge) }}" class="form-control" maxlength="50" placeholder="Más vendido">
                                <label class="form-label fw-semibold mt-3">Orden</label>
                                <input type="number" name="sort_order" value="{{ old('sort_order', $product?->sort_order ?? 0) }}" class="form-control" min="0" max="65535">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card admin-card">
                    <div class="card-header"><i class="bi bi-cpu me-1"></i>Ficha técnica</div>
                    <div class="card-body">
                        {{-- HOSTING --}}
                        <fieldset class="detail-block border-0 pt-0 {{ $currentType === 'hosting' ? '' : 'd-none' }}" data-detail-block="hosting" @disabled($currentType !== 'hosting')>
                            <div class="row g-3">
                                <div class="col-md-3"><label class="form-label fw-semibold">Disco (GB) *</label><input type="number" name="detail[disk_gb]" value="{{ old('detail.disk_gb', $detail?->disk_gb) }}" class="form-control" min="1"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Tipo de disco *</label>
                                    <select name="detail[disk_type]" class="form-select">@foreach (['ssd' => 'SSD', 'nvme' => 'NVMe', 'hdd' => 'HDD'] as $v => $l)<option value="{{ $v }}" @selected(old('detail.disk_type', $detail?->disk_type ?? 'ssd') === $v)>{{ $l }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Transferencia (GB/mes)</label><input type="number" name="detail[bandwidth_gb]" value="{{ old('detail.bandwidth_gb', $detail?->bandwidth_gb) }}" class="form-control" min="1" placeholder="vacío = sin medir"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Cuentas de correo</label><input type="number" name="detail[email_accounts]" value="{{ old('detail.email_accounts', $detail?->email_accounts) }}" class="form-control" min="0" placeholder="vacío = ilimitadas"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Bases de datos</label><input type="number" name="detail[databases]" value="{{ old('detail.databases', $detail?->databases) }}" class="form-control" min="0" placeholder="vacío = ilimitadas"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Dominios adicionales</label><input type="number" name="detail[addon_domains]" value="{{ old('detail.addon_domains', $detail?->addon_domains) }}" class="form-control" min="0" placeholder="vacío = ilimitados"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Subdominios</label><input type="number" name="detail[subdomains]" value="{{ old('detail.subdomains', $detail?->subdomains) }}" class="form-control" min="0"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Panel *</label><input type="text" name="detail[panel]" value="{{ old('detail.panel', $detail?->panel ?? 'cPanel') }}" class="form-control" maxlength="40"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Backups *</label>
                                    <select name="detail[backup_frequency]" class="form-select">@foreach (['daily' => 'Diarios', 'weekly' => 'Semanales', 'none' => 'Sin backups'] as $v => $l)<option value="{{ $v }}" @selected(old('detail.backup_frequency', $detail?->backup_frequency ?? 'daily') === $v)>{{ $l }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-6"><label class="form-label fw-semibold">Ubicación</label><input type="text" name="detail[location]" value="{{ old('detail.location', $detail?->location) }}" class="form-control" maxlength="80" placeholder="Lima, Perú"></div>
                                <div class="col-md-3 d-flex align-items-end"><div class="form-check"><input type="checkbox" name="detail[ssl_included]" value="1" id="ssl" class="form-check-input" @checked(old('detail.ssl_included', $detail?->ssl_included ?? true))><label for="ssl" class="form-check-label">SSL incluido</label></div></div>
                            </div>
                        </fieldset>

                        {{-- VPS --}}
                        <fieldset class="detail-block border-0 pt-0 {{ $currentType === 'vps' ? '' : 'd-none' }}" data-detail-block="vps" @disabled($currentType !== 'vps')>
                            <div class="row g-3">
                                <div class="col-md-3"><label class="form-label fw-semibold">vCPU *</label><input type="number" name="detail[vcpu]" value="{{ old('detail.vcpu', $detail?->vcpu) }}" class="form-control" min="1" max="128"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">RAM (GB) *</label><input type="number" step="0.5" name="detail[ram_gb]" value="{{ old('detail.ram_gb', $detail?->ram_gb) }}" class="form-control" min="0.5"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Disco (GB) *</label><input type="number" name="detail[disk_gb]" value="{{ old('detail.disk_gb', $detail?->disk_gb) }}" class="form-control" min="1"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Tipo de disco *</label>
                                    <select name="detail[disk_type]" class="form-select">@foreach (['nvme' => 'NVMe', 'ssd' => 'SSD', 'hdd' => 'HDD'] as $v => $l)<option value="{{ $v }}" @selected(old('detail.disk_type', $detail?->disk_type ?? 'nvme') === $v)>{{ $l }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Transferencia (TB/mes)</label><input type="number" step="0.5" name="detail[bandwidth_tb]" value="{{ old('detail.bandwidth_tb', $detail?->bandwidth_tb) }}" class="form-control" min="0" placeholder="vacío = sin medir"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">IPv4 *</label><input type="number" name="detail[ipv4_addresses]" value="{{ old('detail.ipv4_addresses', $detail?->ipv4_addresses ?? 1) }}" class="form-control" min="1" max="16"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Virtualización *</label><input type="text" name="detail[virtualization]" value="{{ old('detail.virtualization', $detail?->virtualization ?? 'KVM') }}" class="form-control" maxlength="20"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Ubicación</label><input type="text" name="detail[location]" value="{{ old('detail.location', $detail?->location) }}" class="form-control" maxlength="80"></div>
                                <div class="col-md-6"><label class="form-label fw-semibold">Sistemas operativos</label><textarea name="detail[os_options_text]" rows="3" class="form-control" placeholder="Una por línea:&#10;Ubuntu 24.04&#10;Debian 12&#10;AlmaLinux 9">{{ $linesOf('os_options', $detail?->os_options ?? []) }}</textarea></div>
                                <div class="col-md-6 d-flex align-items-end gap-4">
                                    <div class="form-check"><input type="checkbox" name="detail[root_access]" value="1" id="root" class="form-check-input" @checked(old('detail.root_access', $detail?->root_access ?? true))><label for="root" class="form-check-label">Acceso root</label></div>
                                    <div class="form-check"><input type="checkbox" name="detail[managed]" value="1" id="managed-vps" class="form-check-input" @checked(old('detail.managed', $detail?->managed ?? false))><label for="managed-vps" class="form-check-label">Administrado</label></div>
                                </div>
                            </div>
                        </fieldset>

                        {{-- DEDICADOS --}}
                        <fieldset class="detail-block border-0 pt-0 {{ $currentType === 'dedicated' ? '' : 'd-none' }}" data-detail-block="dedicated" @disabled($currentType !== 'dedicated')>
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label fw-semibold">Modelo de CPU *</label><input type="text" name="detail[cpu_model]" value="{{ old('detail.cpu_model', $detail?->cpu_model) }}" class="form-control" maxlength="120" placeholder="Intel Xeon E-2388G"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Núcleos *</label><input type="number" name="detail[cpu_cores]" value="{{ old('detail.cpu_cores', $detail?->cpu_cores) }}" class="form-control" min="1" max="255"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Hilos</label><input type="number" name="detail[cpu_threads]" value="{{ old('detail.cpu_threads', $detail?->cpu_threads) }}" class="form-control" min="1" max="255"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">RAM (GB) *</label><input type="number" name="detail[ram_gb]" value="{{ old('detail.ram_gb', $detail?->ram_gb) }}" class="form-control" min="1"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Tipo de RAM</label><input type="text" name="detail[ram_type]" value="{{ old('detail.ram_type', $detail?->ram_type) }}" class="form-control" maxlength="20" placeholder="DDR4 ECC"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">RAID</label><input type="text" name="detail[raid]" value="{{ old('detail.raid', $detail?->raid) }}" class="form-control" maxlength="20" placeholder="RAID 1"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">IPv4 *</label><input type="number" name="detail[ipv4_addresses]" value="{{ old('detail.ipv4_addresses', $detail?->ipv4_addresses ?? 1) }}" class="form-control" min="1" max="16"></div>
                                <div class="col-md-6"><label class="form-label fw-semibold">Discos *</label><textarea name="detail[storage_text]" rows="3" class="form-control font-monospace" placeholder="tipo|GB|cantidad — una línea por grupo:&#10;nvme|960|2">{{ $storageText }}</textarea><div class="admin-help">Formato: tipo|GB|cantidad (ej. nvme|960|2).</div></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Uplink (Mbps)</label><input type="number" name="detail[uplink_mbps]" value="{{ old('detail.uplink_mbps', $detail?->uplink_mbps) }}" class="form-control" min="1"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Tráfico (TB/mes)</label><input type="number" step="0.5" name="detail[traffic_tb]" value="{{ old('detail.traffic_tb', $detail?->traffic_tb) }}" class="form-control" min="0" placeholder="vacío = sin medir"></div>
                                <div class="col-md-6"><label class="form-label fw-semibold">Datacenter *</label><input type="text" name="detail[datacenter]" value="{{ old('detail.datacenter', $detail?->datacenter) }}" class="form-control" maxlength="120"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Ubicación *</label><input type="text" name="detail[location]" value="{{ old('detail.location', $detail?->location) }}" class="form-control" maxlength="80" placeholder="Lima, Perú"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Entrega (días) *</label><input type="number" name="detail[setup_days]" value="{{ old('detail.setup_days', $detail?->setup_days ?? 1) }}" class="form-control" min="0" max="60"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Stock</label><input type="number" name="detail[stock]" value="{{ old('detail.stock', $detail?->stock) }}" class="form-control" min="0" placeholder="vacío = bajo pedido"><div class="admin-help">vacío = ilimitado/bajo pedido</div></div>
                                <div class="col-md-3 d-flex align-items-end"><div class="form-check"><input type="checkbox" name="detail[managed]" value="1" id="managed-ded" class="form-check-input" @checked(old('detail.managed', $detail?->managed ?? false))><label for="managed-ded" class="form-check-label">Administrado</label></div></div>
                            </div>
                        </fieldset>

                        {{-- DESARROLLO WEB --}}
                        <fieldset class="detail-block border-0 pt-0 {{ $currentType === 'web_dev' ? '' : 'd-none' }}" data-detail-block="web_dev" @disabled($currentType !== 'web_dev')>
                            <div class="row g-3">
                                <div class="col-md-4"><label class="form-label fw-semibold">Modalidad *</label>
                                    <select name="detail[kind]" class="form-select">
                                        <option value="package" @selected(old('detail.kind', $detail?->kind ?? 'package') === 'package')>Paquete con precio</option>
                                        <option value="custom" @selected(old('detail.kind', $detail?->kind) === 'custom')>A medida (cotización)</option>
                                    </select>
                                    <div class="admin-help">«A medida» no lleva precios: va por cotización.</div>
                                </div>
                                <div class="col-md-2"><label class="form-label fw-semibold">Páginas</label><input type="number" name="detail[pages_included]" value="{{ old('detail.pages_included', $detail?->pages_included) }}" class="form-control" min="1" max="255"></div>
                                <div class="col-md-2"><label class="form-label fw-semibold">Semanas</label><input type="number" name="detail[estimated_weeks]" value="{{ old('detail.estimated_weeks', $detail?->estimated_weeks) }}" class="form-control" min="1" max="255"></div>
                                <div class="col-md-2"><label class="form-label fw-semibold">Revisiones</label><input type="number" name="detail[revisions]" value="{{ old('detail.revisions', $detail?->revisions) }}" class="form-control" min="0" max="255"></div>
                                <div class="col-md-2"><label class="form-label fw-semibold">Soporte (meses) *</label><input type="number" name="detail[support_months]" value="{{ old('detail.support_months', $detail?->support_months ?? 0) }}" class="form-control" min="0" max="255"></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Hosting bonificado (meses) *</label><input type="number" name="detail[hosting_months]" value="{{ old('detail.hosting_months', $detail?->hosting_months ?? 0) }}" class="form-control" min="0" max="255"></div>
                                <div class="col-md-5"><label class="form-label fw-semibold">Stack tecnológico</label><textarea name="detail[tech_stack_text]" rows="2" class="form-control" placeholder="Una por línea: Laravel, MySQL, Bootstrap">{{ $linesOf('tech_stack', $detail?->tech_stack ?? []) }}</textarea></div>
                                <div class="col-md-4 d-flex align-items-end gap-4">
                                    <div class="form-check"><input type="checkbox" name="detail[cms_included]" value="1" id="cms" class="form-check-input" @checked(old('detail.cms_included', $detail?->cms_included ?? false))><label for="cms" class="form-check-label">CMS incluido</label></div>
                                    <div class="form-check"><input type="checkbox" name="detail[seo_basic]" value="1" id="seo" class="form-check-input" @checked(old('detail.seo_basic', $detail?->seo_basic ?? true))><label for="seo" class="form-check-label">SEO básico</label></div>
                                </div>
                                <div class="col-12"><label class="form-label fw-semibold">Notas de alcance</label><textarea name="detail[scope_notes]" rows="2" class="form-control" maxlength="2000">{{ old('detail.scope_notes', $detail?->scope_notes) }}</textarea></div>
                            </div>
                        </fieldset>

                        {{-- SISTEMAS --}}
                        <fieldset class="detail-block border-0 pt-0 {{ $currentType === 'systems' ? '' : 'd-none' }}" data-detail-block="systems" @disabled($currentType !== 'systems')>
                            <div class="row g-3">
                                <div class="col-md-3"><label class="form-label fw-semibold">Versión vigente</label><input type="text" name="detail[current_version]" value="{{ old('detail.current_version', $detail?->current_version) }}" class="form-control" maxlength="20" placeholder="2.1.0"><div class="admin-help">Se registra en el historial de versiones.</div></div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Modelo de licencia *</label>
                                    <select name="detail[license_model]" class="form-select">@foreach (\App\Enums\LicenseModel::cases() as $m)<option value="{{ $m->value }}" @selected(old('detail.license_model', $detail?->license_model?->value ?? 'one_time') === $m->value)>{{ $m->label() }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Alcance *</label>
                                    <select name="detail[license_scope]" class="form-select">@foreach (\App\Enums\LicenseScope::cases() as $s)<option value="{{ $s->value }}" @selected(old('detail.license_scope', $detail?->license_scope?->value ?? 'single_site') === $s->value)>{{ $s->label() }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-3"><label class="form-label fw-semibold">Entrega *</label>
                                    <select name="detail[delivery]" class="form-select">@foreach (\App\Enums\SoftwareDelivery::cases() as $d)<option value="{{ $d->value }}" @selected(old('detail.delivery', $detail?->delivery?->value ?? 'installation') === $d->value)>{{ $d->label() }}</option>@endforeach</select>
                                </div>
                                <div class="col-md-6"><label class="form-label fw-semibold">URL de demo</label><input type="url" name="detail[demo_url]" value="{{ old('detail.demo_url', $detail?->demo_url) }}" class="form-control" maxlength="255" placeholder="https://demo.hostingstore.test/pos"></div>
                                <div class="col-md-2"><label class="form-label fw-semibold">Soporte (meses) *</label><input type="number" name="detail[support_months]" value="{{ old('detail.support_months', $detail?->support_months ?? 3) }}" class="form-control" min="0" max="255"></div>
                                <div class="col-md-2"><label class="form-label fw-semibold">Updates (meses) *</label><input type="number" name="detail[updates_months]" value="{{ old('detail.updates_months', $detail?->updates_months ?? 12) }}" class="form-control" min="0" max="255"></div>
                                <div class="col-md-2 d-flex align-items-end"><div class="form-check"><input type="checkbox" name="detail[installation_included]" value="1" id="install" class="form-check-input" @checked(old('detail.installation_included', $detail?->installation_included ?? true))><label for="install" class="form-check-label">Instalación incluida</label></div></div>
                                <div class="col-md-4"><label class="form-label fw-semibold">Requisitos</label><textarea name="detail[requirements_text]" rows="3" class="form-control" placeholder="Una por línea:&#10;PHP 8.3&#10;MySQL 8">{{ $linesOf('requirements', $detail?->requirements ?? []) }}</textarea></div>
                                <div class="col-md-4"><label class="form-label fw-semibold">Módulos</label><textarea name="detail[modules_text]" rows="3" class="form-control" placeholder="Una por línea:&#10;Ventas y caja&#10;Inventario">{{ $linesOf('modules', $detail?->modules ?? []) }}</textarea></div>
                                <div class="col-md-4"><label class="form-label fw-semibold">Capturas (URLs)</label><textarea name="detail[screenshots_text]" rows="3" class="form-control" placeholder="Una URL por línea">{{ $linesOf('screenshots', $detail?->screenshots ?? []) }}</textarea></div>
                            </div>
                        </fieldset>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card admin-card mb-4">
                    <div class="card-header"><i class="bi bi-toggles me-1"></i>Publicación</div>
                    <div class="card-body">
                        <label class="form-label fw-semibold">Aprovisionamiento *</label>
                        <select name="provisioning_mode" class="form-select mb-3">
                            @foreach (\App\Enums\ProvisioningMode::cases() as $mode)
                                <option value="{{ $mode->value }}" @selected(old('provisioning_mode', $product?->provisioning_mode?->value ?? 'manual') === $mode->value)>{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                        <div class="admin-help mb-3">Automático: el servicio se activa al confirmarse el pago. Manual: lo activa el equipo desde «Servicios».</div>
                        <div class="form-check form-switch mb-2">
                            <input type="checkbox" name="is_active" value="1" id="is-active" class="form-check-input" @checked(old('is_active', $product?->is_active ?? true))>
                            <label for="is-active" class="form-check-label fw-semibold">Activo (visible en el sitio)</label>
                        </div>
                        <div class="form-check form-switch mb-3">
                            <input type="checkbox" name="is_featured" value="1" id="is-featured" class="form-check-input" @checked(old('is_featured', $product?->is_featured ?? false))>
                            <label for="is-featured" class="form-check-label fw-semibold">Destacado (landing)</label>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Guardar cambios' : 'Crear producto' }}</button>
                            <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Volver al listado</a>
                        </div>
                    </div>
                </div>
                @if ($isEdit)
                    <div class="card admin-card">
                        <div class="card-body small">
                            <div class="d-flex justify-content-between"><span class="text-secondary">Creado</span><span>{{ $product->created_at->format('d/m/Y H:i') }}</span></div>
                            <div class="d-flex justify-content-between"><span class="text-secondary">Actualizado</span><span>{{ $product->updated_at->format('d/m/Y H:i') }}</span></div>
                            <a href="{{ route('product.show', $product->slug) }}" target="_blank" rel="noopener" class="d-block mt-2"><i class="bi bi-box-arrow-up-right me-1"></i>Ver página pública</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </form>

    @if ($isEdit)
        {{-- PRECIOS (formularios independientes: no se anidan en el form principal) --}}
        <div class="card admin-card mt-4">
            <div class="card-header"><i class="bi bi-cash-coin me-1"></i>Precios por ciclo <span class="admin-help fw-normal">· moneda {{ config('catalog.currency') }} · renovación vacía = repite el precio de venta</span></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light"><tr><th>Ciclo</th><th>Precio</th><th>Setup</th><th>Renovación</th><th>Activo</th><th class="text-end">Acciones</th></tr></thead>
                        <tbody>
                            @forelse ($product->prices->sortBy(fn ($p) => $p->cycle->months() ?? 0) as $price)
                                <tr>
                                    <td class="fw-semibold">{{ $price->cycle->label() }}</td>
                                    <td colspan="4">
                                        <form action="{{ route('admin.prices.update', [$product, $price]) }}" method="POST" class="row g-2 align-items-center">
                                            @csrf
                                            <input type="hidden" name="cycle" value="{{ $price->cycle->value }}">
                                            <div class="col-auto"><input type="number" step="0.01" min="0" name="price" value="{{ $price->price }}" class="form-control form-control-sm admin-inline-input" required></div>
                                            <div class="col-auto"><input type="number" step="0.01" min="0" name="setup_fee" value="{{ $price->setup_fee }}" class="form-control form-control-sm admin-inline-input"></div>
                                            <div class="col-auto"><input type="number" step="0.01" min="0" name="renewal_price" value="{{ $price->renewal_price }}" class="form-control form-control-sm admin-inline-input" placeholder="repite"></div>
                                            <div class="col-auto form-check ms-2"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="price-active-{{ $price->id }}" @checked($price->is_active)><label class="form-check-label small" for="price-active-{{ $price->id }}">Activo</label></div>
                                            <div class="col-auto"><button class="btn btn-outline-primary btn-sm"><i class="bi bi-check-lg"></i> Guardar</button></div>
                                        </form>
                                    </td>
                                    <td class="text-end">
                                        <form action="{{ route('admin.prices.destroy', [$product, $price]) }}" method="POST" data-confirm="¿Eliminar el precio {{ $price->cycle->label() }}?">
                                            @csrf
                                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-secondary p-3">Sin precios todavía.{{ $product->type === \App\Enums\ProductType::WebDev ? ' Los proyectos «a medida» van por cotización y no necesitan precios.' : '' }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="p-3 border-top">
                    <form action="{{ route('admin.prices.store', $product) }}" method="POST" class="row g-2 align-items-end">
                        @csrf
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Ciclo *</label>
                            <select name="cycle" class="form-select form-select-sm" required>
                                @foreach ($cycles as $cycle)
                                    <option value="{{ $cycle->value }}">{{ $cycle->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-2"><label class="form-label small fw-semibold mb-1">Precio *</label><input type="number" step="0.01" min="0" name="price" class="form-control form-control-sm" required></div>
                        <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Setup</label><input type="number" step="0.01" min="0" name="setup_fee" class="form-control form-control-sm" value="0"></div>
                        <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Renovación</label><input type="number" step="0.01" min="0" name="renewal_price" class="form-control form-control-sm" placeholder="repite"></div>
                        <div class="col-4 col-md-3 d-flex align-items-center gap-2">
                            <div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" id="new-price-active" checked><label for="new-price-active" class="form-check-label small">Activo</label></div>
                            <button class="btn btn-warning btn-sm fw-semibold ms-auto"><i class="bi bi-plus-lg"></i> Agregar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if ($product->type === \App\Enums\ProductType::Systems)
            {{-- VERSIONES --}}
            <div class="card admin-card mt-4">
                <div class="card-header"><i class="bi bi-git me-1"></i>Historial de versiones</div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush">
                        @forelse ($product->versions as $version)
                            <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div>
                                    <span class="fw-bold font-monospace">v{{ $version->version }}</span>
                                    @if ($version->is_current)<span class="badge text-bg-success ms-1">Vigente</span>@endif
                                    <span class="small text-secondary ms-1">{{ $version->released_at?->format('d/m/Y') }}</span>
                                    @if ($version->changelog)<div class="small text-secondary">{{ \Illuminate\Support\Str::limit($version->changelog, 120) }}</div>@endif
                                </div>
                                <div class="d-inline-flex gap-1">
                                    @if (! $version->is_current)
                                        <form action="{{ route('admin.versions.current', [$product, $version]) }}" method="POST">
                                            @csrf
                                            <button class="btn btn-outline-success btn-sm"><i class="bi bi-check-circle me-1"></i>Marcar vigente</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.versions.destroy', [$product, $version]) }}" method="POST" data-confirm="¿Eliminar la versión {{ $version->version }}?">
                                        @csrf
                                        <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-secondary small">Sin versiones registradas.</li>
                        @endforelse
                    </ul>
                    <div class="p-3 border-top">
                        <form action="{{ route('admin.versions.store', $product) }}" method="POST" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-4 col-md-2"><label class="form-label small fw-semibold mb-1">Versión *</label><input type="text" name="version" class="form-control form-control-sm font-monospace" maxlength="20" placeholder="2.2.0" required></div>
                            <div class="col-8 col-md-3"><label class="form-label small fw-semibold mb-1">Lanzamiento</label><input type="date" name="released_at" class="form-control form-control-sm" value="{{ now()->toDateString() }}"></div>
                            <div class="col-8 col-md-4"><label class="form-label small fw-semibold mb-1">Changelog</label><input type="text" name="changelog" class="form-control form-control-sm" maxlength="3000" placeholder="Mejoras y correcciones…"></div>
                            <div class="col-4 col-md-3 d-flex align-items-center gap-2">
                                <div class="form-check"><input type="checkbox" name="is_current" value="1" class="form-check-input" id="new-version-current" checked><label for="new-version-current" class="form-check-label small">Vigente</label></div>
                                <button class="btn btn-warning btn-sm fw-semibold ms-auto"><i class="bi bi-plus-lg"></i> Agregar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @else
        <div class="alert alert-info mt-4 mb-0"><i class="bi bi-info-circle me-1"></i>Guarda el producto para gestionar sus <strong>precios por ciclo</strong> y (en sistemas) su <strong>historial de versiones</strong>.</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        'use strict';
        var typeSelect = document.getElementById('product-type');
        var categorySelect = document.getElementById('product-category');

        function applyType(type) {
            document.querySelectorAll('[data-detail-block]').forEach(function (block) {
                var match = block.dataset.detailBlock === type;
                block.classList.toggle('d-none', !match);
                // fieldset disabled: los campos de bloques ocultos NO se envían
                // (evita que detail[disk_gb] de otro tipo pise al del tipo activo).
                block.disabled = !match;
            });
            if (categorySelect) {
                var valid = false;
                categorySelect.querySelectorAll('option[data-type]').forEach(function (option) {
                    var match = option.dataset.type === type;
                    option.hidden = !match;
                    if (match && option.selected) { valid = true; }
                });
                if (!valid) { categorySelect.value = ''; }
            }
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', function () { applyType(typeSelect.value); });
            applyType(typeSelect.value);
        } else {
            // Edición: el tipo está bloqueado; solo asegurar el estado del bloque visible.
            var visible = document.querySelector('[data-detail-block]:not(.d-none)');
            if (visible) { visible.disabled = false; }
        }
    })();
</script>
@endpush
