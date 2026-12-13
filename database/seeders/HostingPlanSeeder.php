<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use App\Models\HostingPlan;
use Database\Seeders\Concerns\SeedsCatalog;
use Illuminate\Database\Seeder;

class HostingPlanSeeder extends Seeder
{
    use SeedsCatalog;

    public function run(): void
    {
        $plans = [
            [
                'category' => 'hosting-compartido',
                'product' => [
                    'name' => 'Hosting Emprendedor',
                    'slug' => 'hosting-emprendedor',
                    'summary' => 'Tu primera web profesional: rápido, seguro y fácil de administrar.',
                    'features' => ['SSL gratis e ilimitado', 'Panel cPanel en español', 'Backups diarios', 'Migración gratuita desde otro proveedor', 'Soporte por WhatsApp'],
                    'sort_order' => 1,
                ],
                'specs' => ['disk_gb' => 10, 'disk_type' => 'ssd', 'bandwidth_gb' => null, 'email_accounts' => 5, 'databases' => 2, 'addon_domains' => 0, 'subdomains' => 5, 'ssl_included' => true, 'panel' => 'cPanel', 'backup_frequency' => 'daily', 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 9.90, 'annual' => 99.00],
            ],
            [
                'category' => 'hosting-compartido',
                'product' => [
                    'name' => 'Hosting Business',
                    'slug' => 'hosting-business',
                    'summary' => 'Para negocios en crecimiento: varios sitios y correo ilimitado.',
                    'features' => ['SSL gratis e ilimitado', 'Correos ilimitados', 'Bases de datos ilimitadas', 'Backups diarios', 'Aceleración LiteSpeed', 'Soporte prioritario'],
                    'badge' => 'Más vendido',
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
                'specs' => ['disk_gb' => 30, 'disk_type' => 'ssd', 'bandwidth_gb' => null, 'email_accounts' => null, 'databases' => null, 'addon_domains' => 5, 'subdomains' => null, 'ssl_included' => true, 'panel' => 'cPanel', 'backup_frequency' => 'daily', 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 19.90, 'annual' => 199.00],
            ],
            [
                'category' => 'hosting-compartido',
                'product' => [
                    'name' => 'Hosting Corporativo',
                    'slug' => 'hosting-corporativo',
                    'summary' => 'Máximo rendimiento NVMe para sitios de alto tráfico.',
                    'features' => ['Disco NVMe de alto rendimiento', 'Todo ilimitado', 'Backups diarios y bajo demanda', 'IP dedicada opcional', 'Soporte prioritario 24/7'],
                    'sort_order' => 3,
                ],
                'specs' => ['disk_gb' => 80, 'disk_type' => 'nvme', 'bandwidth_gb' => null, 'email_accounts' => null, 'databases' => null, 'addon_domains' => null, 'subdomains' => null, 'ssl_included' => true, 'panel' => 'cPanel', 'backup_frequency' => 'daily', 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 39.90, 'annual' => 399.00],
            ],
            [
                'category' => 'hosting-wordpress',
                'product' => [
                    'name' => 'Hosting WordPress Gestionado',
                    'slug' => 'hosting-wordpress-gestionado',
                    'summary' => 'WordPress optimizado: caché, staging y actualizaciones automáticas.',
                    'features' => ['WP Toolkit incluido', 'Caché LiteSpeed para WordPress', 'Entorno de staging', 'Actualizaciones automáticas', 'Backups diarios'],
                    'sort_order' => 4,
                ],
                'specs' => ['disk_gb' => 25, 'disk_type' => 'nvme', 'bandwidth_gb' => null, 'email_accounts' => 25, 'databases' => null, 'addon_domains' => 2, 'subdomains' => null, 'ssl_included' => true, 'panel' => 'cPanel + WP Toolkit', 'backup_frequency' => 'daily', 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 24.90, 'annual' => 249.00],
            ],
            [
                'category' => 'hosting-correo',
                'product' => [
                    'name' => 'Hosting Correo Pro',
                    'slug' => 'hosting-correo-pro',
                    'summary' => 'Correo profesional con tu dominio, antispam y webmail.',
                    'features' => ['50 cuentas de correo', 'Antispam y antivirus', 'Webmail y Outlook/IMAP', 'DKIM, SPF y DMARC configurados', 'Backups diarios'],
                    'sort_order' => 5,
                ],
                'specs' => ['disk_gb' => 20, 'disk_type' => 'ssd', 'bandwidth_gb' => null, 'email_accounts' => 50, 'databases' => 0, 'addon_domains' => 0, 'subdomains' => 0, 'ssl_included' => true, 'panel' => 'cPanel', 'backup_frequency' => 'daily', 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 12.90, 'annual' => 129.00],
            ],
        ];

        foreach ($plans as $plan) {
            $product = $this->upsertProduct($plan['product']['slug'], $plan['product'] + [
                'category_id' => $this->category($plan['category'])->id,
                'type' => ProductType::Hosting->value,
                'provisioning_mode' => ProvisioningMode::Auto->value,
                'is_active' => true,
                'is_featured' => false,
            ]);

            HostingPlan::updateOrCreate(['product_id' => $product->id], $plan['specs']);

            foreach ($plan['prices'] as $cycle => $price) {
                $this->upsertPrice($product, $cycle, $price);
            }
        }
    }
}
