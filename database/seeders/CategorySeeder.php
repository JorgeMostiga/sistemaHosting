<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $roots = [
            ['type' => 'hosting', 'name' => 'Hosting', 'slug' => 'hosting', 'icon' => 'bi-hdd-stack', 'sort_order' => 1, 'description' => 'Planes compartidos, WordPress y correo profesional con SSL incluido.'],
            ['type' => 'domains', 'name' => 'Dominios', 'slug' => 'dominios', 'icon' => 'bi-globe2', 'sort_order' => 2, 'description' => 'Registro, renovación y transferencia de dominios .pe, .com y más.'],
            ['type' => 'vps', 'name' => 'VPS', 'slug' => 'vps', 'icon' => 'bi-cpu', 'sort_order' => 3, 'description' => 'Servidores virtuales KVM con NVMe, acceso root y escalado flexible.'],
            ['type' => 'dedicated', 'name' => 'Servidores Dedicados', 'slug' => 'servidores-dedicados', 'icon' => 'bi-hdd-rack', 'sort_order' => 4, 'description' => 'Hardware dedicado de alto rendimiento con aprovisionamiento asistido.'],
            ['type' => 'web_dev', 'name' => 'Desarrollo Web', 'slug' => 'desarrollo-web', 'icon' => 'bi-code-slash', 'sort_order' => 5, 'description' => 'Paquetes web con alcance cerrado o proyectos a medida por cotización.'],
            ['type' => 'systems', 'name' => 'Sistemas Listos', 'slug' => 'sistemas', 'icon' => 'bi-box-seam', 'sort_order' => 6, 'description' => 'Sistemas ya hechos: licencia, demo, instalación y soporte.'],
        ];

        foreach ($roots as $root) {
            Category::updateOrCreate(
                ['slug' => $root['slug']],
                $root + ['parent_id' => null, 'is_active' => true],
            );
        }

        $children = [
            ['parent' => 'hosting', 'type' => 'hosting', 'name' => 'Hosting Compartido', 'slug' => 'hosting-compartido', 'icon' => 'bi-hdd', 'sort_order' => 1],
            ['parent' => 'hosting', 'type' => 'hosting', 'name' => 'Hosting WordPress', 'slug' => 'hosting-wordpress', 'icon' => 'bi-wordpress', 'sort_order' => 2],
            ['parent' => 'hosting', 'type' => 'hosting', 'name' => 'Hosting Correo', 'slug' => 'hosting-correo', 'icon' => 'bi-envelope-at', 'sort_order' => 3],
            ['parent' => 'vps', 'type' => 'vps', 'name' => 'VPS Linux', 'slug' => 'vps-linux', 'icon' => 'bi-ubuntu', 'sort_order' => 1],
            ['parent' => 'vps', 'type' => 'vps', 'name' => 'VPS Windows', 'slug' => 'vps-windows', 'icon' => 'bi-windows', 'sort_order' => 2],
            ['parent' => 'systems', 'type' => 'systems', 'name' => 'Punto de Venta', 'slug' => 'sistemas-ventas', 'icon' => 'bi-cart-check', 'sort_order' => 1],
            ['parent' => 'systems', 'type' => 'systems', 'name' => 'Reservas y Citas', 'slug' => 'sistemas-reservas', 'icon' => 'bi-calendar-check', 'sort_order' => 2],
            ['parent' => 'systems', 'type' => 'systems', 'name' => 'Ecommerce', 'slug' => 'sistemas-ecommerce', 'icon' => 'bi-bag', 'sort_order' => 3],
        ];

        foreach ($children as $child) {
            $parentId = Category::where('slug', $child['parent'])->value('id');

            Category::updateOrCreate(
                ['slug' => $child['slug']],
                [
                    'parent_id' => $parentId,
                    'type' => $child['type'],
                    'name' => $child['name'],
                    'icon' => $child['icon'],
                    'sort_order' => $child['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
