<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use App\Models\DedicatedServer;
use Database\Seeders\Concerns\SeedsCatalog;
use Illuminate\Database\Seeder;

class DedicatedServerSeeder extends Seeder
{
    use SeedsCatalog;

    public function run(): void
    {
        $servers = [
            [
                'product' => [
                    'name' => 'Servidor Dedicado Essential',
                    'slug' => 'dedicado-essential',
                    'summary' => 'Hardware dedicado para aplicaciones críticas de pymes.',
                    'features' => ['CPU Intel Xeon dedicada', 'RAM DDR4 ECC', 'RAID 1 por hardware', 'Uplink 1 Gbps', 'KVM over IP bajo pedido', 'Aprovisionamiento en 48 horas'],
                    'sort_order' => 1,
                ],
                'specs' => [
                    'cpu_model' => 'Intel Xeon E-2336',
                    'cpu_cores' => 6,
                    'cpu_threads' => 12,
                    'ram_gb' => 32,
                    'ram_type' => 'DDR4 ECC',
                    'storage' => [['type' => 'nvme', 'size_gb' => 960, 'count' => 2]],
                    'raid' => 'RAID 1',
                    'uplink_mbps' => 1000,
                    'traffic_tb' => null,
                    'ipv4_addresses' => 2,
                    'datacenter' => 'Lima – Perú (Tier III)',
                    'location' => 'Lima, Perú',
                    'setup_days' => 2,
                    'stock' => 3,
                    'managed' => false,
                ],
                'prices' => ['monthly' => 350.00, 'annual' => 3500.00],
            ],
            [
                'product' => [
                    'name' => 'Servidor Dedicado Performance',
                    'slug' => 'dedicado-performance',
                    'summary' => '16 núcleos y almacenamiento híbrido para cargas exigentes.',
                    'features' => ['CPU Intel Xeon Silver dedicada', 'RAM DDR4 ECC ampliable', 'NVMe + HDD en RAID 10', 'Uplink 1 Gbps con tráfico sin medir', '4 IPv4 dedicadas', 'Administración opcional'],
                    'badge' => 'Alto rendimiento',
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
                'specs' => [
                    'cpu_model' => 'Intel Xeon Silver 4314',
                    'cpu_cores' => 16,
                    'cpu_threads' => 32,
                    'ram_gb' => 64,
                    'ram_type' => 'DDR4 ECC',
                    'storage' => [
                        ['type' => 'nvme', 'size_gb' => 1920, 'count' => 2],
                        ['type' => 'hdd', 'size_gb' => 4000, 'count' => 2],
                    ],
                    'raid' => 'RAID 10',
                    'uplink_mbps' => 1000,
                    'traffic_tb' => null,
                    'ipv4_addresses' => 4,
                    'datacenter' => 'Dallas – USA (Tier IV)',
                    'location' => 'Dallas, USA',
                    'setup_days' => 3,
                    'stock' => null,
                    'managed' => false,
                ],
                'prices' => ['monthly' => 620.00, 'annual' => 6200.00],
            ],
        ];

        foreach ($servers as $server) {
            $product = $this->upsertProduct($server['product']['slug'], $server['product'] + [
                'category_id' => $this->category('servidores-dedicados')->id,
                'type' => ProductType::Dedicated->value,
                'provisioning_mode' => ProvisioningMode::Manual->value,
                'is_active' => true,
                'is_featured' => false,
            ]);

            DedicatedServer::updateOrCreate(['product_id' => $product->id], $server['specs']);

            foreach ($server['prices'] as $cycle => $price) {
                $this->upsertPrice($product, $cycle, $price);
            }
        }
    }
}
