<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use App\Models\VpsPlan;
use Database\Seeders\Concerns\SeedsCatalog;
use Illuminate\Database\Seeder;

class VpsPlanSeeder extends Seeder
{
    use SeedsCatalog;

    public function run(): void
    {
        $plans = [
            [
                'category' => 'vps-linux',
                'product' => [
                    'name' => 'VPS Cloud Start',
                    'slug' => 'vps-cloud-start',
                    'summary' => 'Tu primer servidor virtual con acceso root y disco NVMe.',
                    'features' => ['Acceso root completo', 'Disco NVMe', 'Reinicio y reinstalación desde el panel', 'Anti-DDoS incluido', 'IPv4 dedicada'],
                    'sort_order' => 1,
                ],
                'specs' => ['vcpu' => 2, 'ram_gb' => 4.0, 'disk_gb' => 60, 'disk_type' => 'nvme', 'bandwidth_tb' => 5.00, 'ipv4_addresses' => 1, 'virtualization' => 'KVM', 'os_options' => ['Ubuntu 24.04', 'Debian 12', 'AlmaLinux 9', 'Rocky Linux 9'], 'root_access' => true, 'managed' => false, 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 45.00, 'annual' => 450.00],
            ],
            [
                'category' => 'vps-linux',
                'product' => [
                    'name' => 'VPS Cloud Pro',
                    'slug' => 'vps-cloud-pro',
                    'summary' => 'Equilibrio ideal para aplicaciones en producción y ecommerce.',
                    'features' => ['Acceso root completo', 'Disco NVMe', 'Snapshots semanales', 'Anti-DDoS incluido', 'Escalado sin reinstalar'],
                    'badge' => 'Recomendado',
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
                'specs' => ['vcpu' => 4, 'ram_gb' => 8.0, 'disk_gb' => 120, 'disk_type' => 'nvme', 'bandwidth_tb' => 10.00, 'ipv4_addresses' => 1, 'virtualization' => 'KVM', 'os_options' => ['Ubuntu 24.04', 'Debian 12', 'AlmaLinux 9', 'Rocky Linux 9'], 'root_access' => true, 'managed' => false, 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 85.00, 'annual' => 850.00],
            ],
            [
                'category' => 'vps-linux',
                'product' => [
                    'name' => 'VPS Cloud Power',
                    'slug' => 'vps-cloud-power',
                    'summary' => 'Potencia para bases de datos, APIs exigentes y multi-sitio.',
                    'features' => ['Acceso root completo', 'Disco NVMe', 'Transferencia sin medir', '2 IPv4 dedicadas', 'Snapshots diarios', 'Soporte prioritario'],
                    'sort_order' => 3,
                ],
                'specs' => ['vcpu' => 8, 'ram_gb' => 16.0, 'disk_gb' => 240, 'disk_type' => 'nvme', 'bandwidth_tb' => null, 'ipv4_addresses' => 2, 'virtualization' => 'KVM', 'os_options' => ['Ubuntu 24.04', 'Debian 12', 'AlmaLinux 9', 'Rocky Linux 9'], 'root_access' => true, 'managed' => false, 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 159.00, 'annual' => 1590.00],
            ],
            [
                'category' => 'vps-windows',
                'product' => [
                    'name' => 'VPS Windows Pro',
                    'slug' => 'vps-windows-pro',
                    'summary' => 'Windows Server con RDP y licencia incluida.',
                    'features' => ['Licencia Windows Server incluida', 'Acceso por Escritorio Remoto (RDP)', 'Disco NVMe', 'Anti-DDoS incluido'],
                    'sort_order' => 4,
                ],
                'specs' => ['vcpu' => 4, 'ram_gb' => 8.0, 'disk_gb' => 120, 'disk_type' => 'nvme', 'bandwidth_tb' => 10.00, 'ipv4_addresses' => 1, 'virtualization' => 'KVM', 'os_options' => ['Windows Server 2022', 'Windows Server 2025'], 'root_access' => true, 'managed' => false, 'location' => 'Lima, Perú'],
                'prices' => ['monthly' => 119.00, 'annual' => 1190.00],
            ],
        ];

        foreach ($plans as $plan) {
            $product = $this->upsertProduct($plan['product']['slug'], $plan['product'] + [
                'category_id' => $this->category($plan['category'])->id,
                'type' => ProductType::Vps->value,
                'provisioning_mode' => ProvisioningMode::Auto->value,
                'is_active' => true,
                'is_featured' => false,
            ]);

            VpsPlan::updateOrCreate(['product_id' => $product->id], $plan['specs']);

            foreach ($plan['prices'] as $cycle => $price) {
                $this->upsertPrice($product, $cycle, $price);
            }
        }
    }
}
