<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use App\Models\SoftwareSystem;
use App\Models\SystemVersion;
use Database\Seeders\Concerns\SeedsCatalog;
use Illuminate\Database\Seeder;

class SoftwareSystemSeeder extends Seeder
{
    use SeedsCatalog;

    public function run(): void
    {
        $systems = [
            [
                'category' => 'sistemas-ventas',
                'product' => [
                    'name' => 'POS Ventas e Inventario',
                    'slug' => 'sis-pos-ventas',
                    'summary' => 'Punto de venta con inventario multi-almacén y facturación.',
                    'features' => ['Ventas rápidas con lector de código de barras', 'Inventario multi-almacén', 'Caja, turnos y arqueos', 'Compras y proveedores', 'Reportes de utilidad', 'Usuarios y roles'],
                    'badge' => 'Listo para usar',
                    'is_featured' => true,
                    'sort_order' => 1,
                ],
                'specs' => [
                    'current_version' => '2.4.1',
                    'license_model' => 'one_time',
                    'license_scope' => 'single_site',
                    'delivery' => 'installation',
                    'demo_url' => 'https://demo.hostingstore.test/pos',
                    'installation_included' => true,
                    'support_months' => 3,
                    'updates_months' => 12,
                    'requirements' => ['php' => '8.3+', 'mysql' => '8.0+ / MariaDB 10.6+', 'servidor' => 'Hosting compartido o VPS'],
                    'modules' => ['Ventas y caja', 'Inventario', 'Compras', 'Clientes', 'Reportes', 'Usuarios y roles'],
                ],
                'prices' => ['one_time' => 450.00],
                'versions' => [
                    ['version' => '2.4.1', 'released_at' => '2026-11-20', 'is_current' => true, 'changelog' => 'Corrección de redondeo en comprobantes y mejora de velocidad en reportes.'],
                    ['version' => '2.4.0', 'released_at' => '2026-09-05', 'is_current' => false, 'changelog' => 'Nuevo módulo de compras y proveedores; exportación Excel.'],
                    ['version' => '2.3.0', 'released_at' => '2026-06-15', 'is_current' => false, 'changelog' => 'Soporte multi-almacén y transferencias de stock.'],
                ],
            ],
            [
                'category' => 'sistemas-reservas',
                'product' => [
                    'name' => 'Reservas y Citas Online',
                    'slug' => 'sis-reservas-citas',
                    'summary' => 'Agenda online con recordatorios y pagos parciales.',
                    'features' => ['Reservas 24/7 desde tu web', 'Recordatorios por WhatsApp y correo', 'Pagos parciales y señas', 'Multi-sede y multi-profesional', 'Reportes de ocupación'],
                    'sort_order' => 2,
                ],
                'specs' => [
                    'current_version' => '1.8.0',
                    'license_model' => 'subscription',
                    'license_scope' => 'single_site',
                    'delivery' => 'saas',
                    'demo_url' => 'https://demo.hostingstore.test/reservas',
                    'installation_included' => true,
                    'support_months' => 12,
                    'updates_months' => 12,
                    'requirements' => ['navegador' => 'Chrome / Edge / Firefox actualizados', 'internet' => 'Conexión estable'],
                    'modules' => ['Agenda', 'Clientes', 'Pagos', 'Recordatorios', 'Reportes'],
                ],
                'prices' => ['monthly' => 49.00, 'annual' => 490.00],
                'versions' => [
                    ['version' => '1.8.0', 'released_at' => '2026-10-01', 'is_current' => true, 'changelog' => 'Recordatorios por WhatsApp y vista semanal de agenda.'],
                    ['version' => '1.7.2', 'released_at' => '2026-07-12', 'is_current' => false, 'changelog' => 'Mejoras de rendimiento y correcciones menores.'],
                ],
            ],
            [
                'category' => 'sistemas-ecommerce',
                'product' => [
                    'name' => 'Tienda Online Lista',
                    'slug' => 'sis-tienda-lista',
                    'summary' => 'Ecommerce completo con código fuente y pagos peruanos.',
                    'features' => ['Catálogo, carrito y checkout', 'Pagos Niubiz / Culqi / Yape', 'Cupones y campañas', 'Panel administrativo completo', 'SEO y blog integrados', 'Código fuente incluido'],
                    'sort_order' => 3,
                ],
                'specs' => [
                    'current_version' => '3.1.0',
                    'license_model' => 'one_time',
                    'license_scope' => 'source_code',
                    'delivery' => 'download',
                    'demo_url' => 'https://demo.hostingstore.test/tienda',
                    'installation_included' => false,
                    'support_months' => 6,
                    'updates_months' => 12,
                    'requirements' => ['php' => '8.3+', 'mysql' => '8.0+ / MariaDB 10.6+', 'composer' => '2.x'],
                    'modules' => ['Catálogo', 'Carrito y checkout', 'Pedidos', 'Cupones', 'Blog', 'Reportes'],
                ],
                'prices' => ['one_time' => 890.00],
                'versions' => [
                    ['version' => '3.1.0', 'released_at' => '2026-11-02', 'is_current' => true, 'changelog' => 'Integración Yape y nuevo checkout en un paso.'],
                    ['version' => '3.0.0', 'released_at' => '2026-08-20', 'is_current' => false, 'changelog' => 'Rediseño del panel administrativo y API de productos.'],
                ],
            ],
        ];

        foreach ($systems as $system) {
            $product = $this->upsertProduct($system['product']['slug'], $system['product'] + [
                'category_id' => $this->category($system['category'])->id,
                'type' => ProductType::Systems->value,
                'provisioning_mode' => ProvisioningMode::Auto->value,
                'is_active' => true,
                'is_featured' => false,
            ]);

            SoftwareSystem::updateOrCreate(['product_id' => $product->id], $system['specs']);

            foreach ($system['versions'] as $version) {
                SystemVersion::updateOrCreate(
                    ['product_id' => $product->id, 'version' => $version['version']],
                    $version,
                );
            }

            foreach ($system['prices'] as $cycle => $price) {
                $this->upsertPrice($product, $cycle, $price);
            }
        }
    }
}
