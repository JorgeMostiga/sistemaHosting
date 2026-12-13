<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use App\Models\WebdevPackage;
use Database\Seeders\Concerns\SeedsCatalog;
use Illuminate\Database\Seeder;

class WebdevPackageSeeder extends Seeder
{
    use SeedsCatalog;

    public function run(): void
    {
        $packages = [
            [
                'product' => [
                    'name' => 'Landing Profesional',
                    'slug' => 'web-landing-profesional',
                    'summary' => 'Página de aterrizaje de alto impacto para captar clientes.',
                    'features' => ['Diseño responsive a medida', 'Formulario de contacto y WhatsApp', 'SEO básico y velocidad optimizada', 'Integración con Google Analytics', 'Entrega en 2 semanas'],
                    'sort_order' => 1,
                ],
                'specs' => ['kind' => 'package', 'pages_included' => 1, 'estimated_weeks' => 2, 'revisions' => 2, 'support_months' => 1, 'cms_included' => false, 'seo_basic' => true, 'hosting_months' => 6, 'tech_stack' => ['HTML5', 'Bootstrap 5', 'JavaScript']],
                'prices' => ['one_time' => 900.00],
            ],
            [
                'product' => [
                    'name' => 'Web Corporativa',
                    'slug' => 'web-corporativa',
                    'summary' => 'Sitio institucional autogestionable para tu empresa.',
                    'features' => ['Hasta 8 secciones/páginas', 'Panel autogestionable (CMS)', 'Blog y formulario de contacto', 'SEO básico y sitemap', 'Correo profesional configurado', 'Hosting bonificado 12 meses'],
                    'badge' => 'Popular',
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
                'specs' => ['kind' => 'package', 'pages_included' => 8, 'estimated_weeks' => 4, 'revisions' => 3, 'support_months' => 3, 'cms_included' => true, 'seo_basic' => true, 'hosting_months' => 12, 'tech_stack' => ['Laravel', 'MySQL', 'Bootstrap 5']],
                'prices' => ['one_time' => 1800.00],
            ],
            [
                'product' => [
                    'name' => 'Tienda Online',
                    'slug' => 'web-tienda-online',
                    'summary' => 'Ecommerce completo con pagos en línea y panel de ventas.',
                    'features' => ['Catálogo, carrito y checkout', 'Pagos Niubiz / Culqi / Yape', 'Panel de pedidos e inventario', 'Cupones y reportes de ventas', 'Capacitación de uso incluida', 'Hosting bonificado 12 meses'],
                    'sort_order' => 3,
                ],
                'specs' => ['kind' => 'package', 'pages_included' => 15, 'estimated_weeks' => 8, 'revisions' => 3, 'support_months' => 6, 'cms_included' => true, 'seo_basic' => true, 'hosting_months' => 12, 'tech_stack' => ['Laravel', 'MySQL', 'Bootstrap 5', 'Niubiz/Culqi']],
                'prices' => ['one_time' => 3500.00],
            ],
            [
                'product' => [
                    'name' => 'Proyecto a Medida',
                    'slug' => 'web-proyecto-a-medida',
                    'summary' => 'Cuéntanos tu idea y recibe una propuesta técnica y económica por etapas.',
                    'features' => ['Análisis de requerimientos sin costo', 'Propuesta técnica y económica', 'Cronograma por etapas y entregables', 'Contrato, garantía y soporte post-lanzamiento'],
                    'sort_order' => 4,
                ],
                'specs' => [
                    'kind' => 'custom',
                    'pages_included' => null,
                    'estimated_weeks' => null,
                    'revisions' => null,
                    'support_months' => 0,
                    'cms_included' => false,
                    'seo_basic' => true,
                    'hosting_months' => 0,
                    'tech_stack' => ['Laravel', 'MySQL', 'APIs a medida'],
                    'scope_notes' => 'El alcance, la estimación y las etapas se definen en la cotización. Responde el formulario de solicitud y un asesor te contactará en menos de 24 horas hábiles.',
                ],
                'prices' => [],
            ],
        ];

        foreach ($packages as $package) {
            $product = $this->upsertProduct($package['product']['slug'], $package['product'] + [
                'category_id' => $this->category('desarrollo-web')->id,
                'type' => ProductType::WebDev->value,
                'provisioning_mode' => ProvisioningMode::Manual->value,
                'is_active' => true,
                'is_featured' => false,
            ]);

            WebdevPackage::updateOrCreate(['product_id' => $product->id], $package['specs']);

            foreach ($package['prices'] as $cycle => $price) {
                $this->upsertPrice($product, $cycle, $price);
            }
        }
    }
}
