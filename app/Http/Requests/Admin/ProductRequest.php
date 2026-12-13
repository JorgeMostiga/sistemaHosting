<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta/edición de productos del catálogo (Fase 4).
 * - El tipo se elige al crear y queda bloqueado al editar (la ficha 1:1 depende de él).
 * - Los campos de la ficha técnica vienen anidados en detail[...] según el tipo.
 * - Los listados (features, SOs, módulos, requisitos…) se escriben una por línea.
 * - El almacenamiento de dedicados se escribe "tipo|GB|cantidad" por línea.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $type = $product?->type?->value ?? (string) $this->input('type', ProductType::Hosting->value);

        $name = trim((string) $this->input('name', ''));
        $detail = (array) $this->input('detail', []);

        // Listados de una línea por ítem → arrays JSON.
        foreach (['os_options', 'tech_stack', 'requirements', 'modules', 'screenshots'] as $key) {
            if (array_key_exists($key.'_text', $detail)) {
                $detail[$key] = $this->lines((string) $detail[$key.'_text']);
                unset($detail[$key.'_text']);
            }
        }

        // Discos de dedicados: "nvme|960|2" por línea.
        if (array_key_exists('storage_text', $detail)) {
            $detail['storage'] = collect($this->lines((string) $detail['storage_text']))
                ->map(function (string $line) {
                    $parts = array_map('trim', explode('|', $line));

                    return [
                        'type' => $parts[0] ?? 'nvme',
                        'size_gb' => (int) ($parts[1] ?? 0),
                        'count' => max(1, (int) ($parts[2] ?? 1)),
                    ];
                })
                ->values()
                ->all();
            unset($detail['storage_text']);
        }

        // Cadenas vacías → null (recursos "ilimitados" y opcionales).
        foreach ($detail as $key => $value) {
            if ($value === '') {
                $detail[$key] = null;
            }
        }

        // Checkboxes de la ficha (ausentes = false).
        $bools = [
            'hosting' => ['ssl_included'],
            'vps' => ['root_access', 'managed'],
            'dedicated' => ['managed'],
            'web_dev' => ['cms_included', 'seo_basic'],
            'systems' => ['installation_included'],
        ];

        foreach ($bools[$type] ?? [] as $key) {
            $detail[$key] = $this->boolean('detail.'.$key);
        }

        $this->merge([
            'type' => $type,
            'name' => $name,
            'slug' => trim((string) $this->input('slug', '')) ?: Str::slug($name),
            'features' => $this->lines((string) $this->input('features_text', '')),
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            'sort_order' => $this->input('sort_order', 0),
            'detail' => $detail,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Product|null $product */
        $product = $this->route('product');
        $type = (string) $this->input('type');

        $base = [
            'type' => ['required', Rule::in(array_column(ProductType::cases(), 'value'))],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('type', $type)],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', 'alpha_dash', Rule::unique('products', 'slug')->ignore($product?->id)],
            'summary' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'features' => ['nullable', 'array', 'max:20'],
            'features.*' => ['string', 'max:120'],
            'badge' => ['nullable', 'string', 'max:50'],
            'provisioning_mode' => ['required', Rule::in(['auto', 'manual'])],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'detail' => ['array'],
        ];

        $detail = match ($type) {
            ProductType::Hosting->value => [
                'detail.disk_gb' => ['required', 'integer', 'min:1', 'max:100000'],
                'detail.disk_type' => ['required', Rule::in(['ssd', 'nvme', 'hdd'])],
                'detail.bandwidth_gb' => ['nullable', 'integer', 'min:1'],
                'detail.email_accounts' => ['nullable', 'integer', 'min:0', 'max:65535'],
                'detail.databases' => ['nullable', 'integer', 'min:0', 'max:65535'],
                'detail.addon_domains' => ['nullable', 'integer', 'min:0', 'max:65535'],
                'detail.subdomains' => ['nullable', 'integer', 'min:0', 'max:65535'],
                'detail.ssl_included' => ['boolean'],
                'detail.panel' => ['required', 'string', 'max:40'],
                'detail.backup_frequency' => ['required', 'string', 'max:20'],
                'detail.location' => ['nullable', 'string', 'max:80'],
            ],
            ProductType::Vps->value => [
                'detail.vcpu' => ['required', 'integer', 'min:1', 'max:128'],
                'detail.ram_gb' => ['required', 'numeric', 'min:0.5', 'max:9999'],
                'detail.disk_gb' => ['required', 'integer', 'min:1', 'max:100000'],
                'detail.disk_type' => ['required', Rule::in(['nvme', 'ssd', 'hdd'])],
                'detail.bandwidth_tb' => ['nullable', 'numeric', 'min:0', 'max:9999'],
                'detail.ipv4_addresses' => ['required', 'integer', 'min:1', 'max:16'],
                'detail.virtualization' => ['required', 'string', 'max:20'],
                'detail.os_options' => ['nullable', 'array', 'max:12'],
                'detail.os_options.*' => ['string', 'max:60'],
                'detail.root_access' => ['boolean'],
                'detail.managed' => ['boolean'],
                'detail.location' => ['nullable', 'string', 'max:80'],
            ],
            ProductType::Dedicated->value => [
                'detail.cpu_model' => ['required', 'string', 'max:120'],
                'detail.cpu_cores' => ['required', 'integer', 'min:1', 'max:255'],
                'detail.cpu_threads' => ['nullable', 'integer', 'min:1', 'max:255'],
                'detail.ram_gb' => ['required', 'integer', 'min:1', 'max:65535'],
                'detail.ram_type' => ['nullable', 'string', 'max:20'],
                'detail.storage' => ['required', 'array', 'min:1', 'max:8'],
                'detail.storage.*.type' => ['required', 'string', 'max:10'],
                'detail.storage.*.size_gb' => ['required', 'integer', 'min:1'],
                'detail.storage.*.count' => ['required', 'integer', 'min:1', 'max:24'],
                'detail.raid' => ['nullable', 'string', 'max:20'],
                'detail.uplink_mbps' => ['nullable', 'integer', 'min:1'],
                'detail.traffic_tb' => ['nullable', 'numeric', 'min:0', 'max:9999'],
                'detail.ipv4_addresses' => ['required', 'integer', 'min:1', 'max:16'],
                'detail.datacenter' => ['required', 'string', 'max:120'],
                'detail.location' => ['required', 'string', 'max:80'],
                'detail.setup_days' => ['required', 'integer', 'min:0', 'max:60'],
                'detail.stock' => ['nullable', 'integer', 'min:0', 'max:65535'],
                'detail.managed' => ['boolean'],
            ],
            ProductType::WebDev->value => [
                'detail.kind' => ['required', Rule::in(['package', 'custom'])],
                'detail.pages_included' => ['nullable', 'integer', 'min:1', 'max:255'],
                'detail.estimated_weeks' => ['nullable', 'integer', 'min:1', 'max:255'],
                'detail.revisions' => ['nullable', 'integer', 'min:0', 'max:255'],
                'detail.support_months' => ['required', 'integer', 'min:0', 'max:255'],
                'detail.cms_included' => ['boolean'],
                'detail.seo_basic' => ['boolean'],
                'detail.hosting_months' => ['required', 'integer', 'min:0', 'max:255'],
                'detail.tech_stack' => ['nullable', 'array', 'max:12'],
                'detail.tech_stack.*' => ['string', 'max:60'],
                'detail.scope_notes' => ['nullable', 'string', 'max:2000'],
            ],
            ProductType::Systems->value => [
                'detail.current_version' => ['nullable', 'string', 'max:20'],
                'detail.license_model' => ['required', Rule::in(['one_time', 'subscription'])],
                'detail.license_scope' => ['required', Rule::in(['single_site', 'multi_site', 'source_code'])],
                'detail.delivery' => ['required', Rule::in(['download', 'installation', 'saas'])],
                'detail.demo_url' => ['nullable', 'url', 'max:255'],
                'detail.installation_included' => ['boolean'],
                'detail.support_months' => ['required', 'integer', 'min:0', 'max:255'],
                'detail.updates_months' => ['required', 'integer', 'min:0', 'max:255'],
                'detail.requirements' => ['nullable', 'array', 'max:12'],
                'detail.requirements.*' => ['string', 'max:120'],
                'detail.modules' => ['nullable', 'array', 'max:20'],
                'detail.modules.*' => ['string', 'max:120'],
                'detail.screenshots' => ['nullable', 'array', 'max:8'],
                'detail.screenshots.*' => ['url', 'max:255'],
            ],
            default => [],
        };

        return array_merge($base, $detail);
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category_id' => 'categoría',
            'name' => 'nombre',
            'slug' => 'slug',
            'summary' => 'resumen',
            'description' => 'descripción',
            'provisioning_mode' => 'modo de aprovisionamiento',
            'detail.disk_gb' => 'disco (GB)',
            'detail.vcpu' => 'vCPU',
            'detail.ram_gb' => 'RAM (GB)',
            'detail.cpu_model' => 'modelo de CPU',
            'detail.cpu_cores' => 'núcleos',
            'detail.storage' => 'discos',
            'detail.datacenter' => 'datacenter',
            'detail.location' => 'ubicación',
            'detail.panel' => 'panel',
            'detail.kind' => 'tipo de paquete',
            'detail.license_model' => 'modelo de licencia',
            'detail.license_scope' => 'alcance de licencia',
            'detail.delivery' => 'forma de entrega',
            'detail.demo_url' => 'URL de demo',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'La categoría elegida no existe o no corresponde al tipo de producto.',
            'slug.alpha_dash' => 'El slug solo admite letras, números, guiones y guiones bajos.',
            'detail.storage.required' => 'Agrega al menos un disco con el formato tipo|GB|cantidad (ej. nvme|960|2).',
        ];
    }

    /** @return array<int, string> */
    private function lines(string $text): array
    {
        return collect(preg_split('/\r\n|\r|\n/', $text) ?: [])
            ->map(fn (string $line) => trim($line))
            ->filter(fn (string $line) => $line !== '')
            ->values()
            ->all();
    }
}
