<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Enums\ReviewStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Reseñas demo: clientes de ejemplo + 10 reseñas (8 aprobadas — 3 destacadas —,
 * 1 pendiente y 1 rechazada) para ver portada, /resenas y la moderación admin.
 * Idempotente: updateOrCreate por (user_id, product_id).
 */
class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $clients = [
            ['name' => 'Lucía Fernández', 'email' => 'lucia.fernandez@hostingstore.test', 'city' => 'Lima'],
            ['name' => 'Carlos Mendoza', 'email' => 'carlos.mendoza@hostingstore.test', 'city' => 'Arequipa'],
            ['name' => 'María Torres', 'email' => 'maria.torres@hostingstore.test', 'city' => 'Trujillo'],
            ['name' => 'Jorge Ramírez', 'email' => 'jorge.ramirez@hostingstore.test', 'city' => 'Cusco'],
            ['name' => 'Ana Gutiérrez', 'email' => 'ana.gutierrez@hostingstore.test', 'city' => 'Lima'],
            ['name' => 'Luis Paredes', 'email' => 'luis.paredes@hostingstore.test', 'city' => 'Piura'],
            ['name' => 'Rosa Quispe', 'email' => 'rosa.quispe@hostingstore.test', 'city' => 'Huancayo'],
            ['name' => 'Diego Salazar', 'email' => 'diego.salazar@hostingstore.test', 'city' => 'Chiclayo'],
        ];

        $users = [];
        foreach ($clients as $client) {
            $users[] = User::updateOrCreate(
                ['email' => $client['email']],
                [
                    'name' => $client['name'],
                    'password' => 'password',
                    'role' => UserRole::Client->value,
                    'email_verified_at' => now(),
                    'city' => $client['city'],
                    'country' => 'PE',
                ],
            );
        }

        // Productos por tipo (sin depender de slugs concretos).
        $hosting = Product::ofType(ProductType::Hosting)->ordered()->get();
        $vps = Product::ofType(ProductType::Vps)->ordered()->get();
        $systems = Product::ofType(ProductType::Systems)->ordered()->get();
        $webdev = Product::ofType(ProductType::WebDev)->ordered()->get();

        $reviews = [
            [$users[0], $hosting[1] ?? $hosting->first(), 5, 'Migración sin cortes', 'Migraron mi web desde otro proveedor sin downtime y el SSL quedó listo el mismo día. El soporte por WhatsApp responde en minutos, no en días.', true, 12],
            [$users[1], $vps->first(), 5, 'VPS rápido y estable', 'El VPS con NVMe se nota muchísimo en la velocidad de mi tienda. Acceso root completo y el panel de reinicio me salvó un domingo.', true, 9],
            [$users[2], $systems->first(), 5, 'El POS cambió mi negocio', 'Implementaron el sistema POS en mi bodega en una semana. La licencia es de pago único y las actualizaciones del primer año vinieron incluidas.', true, 6],
            [$users[3], $hosting->first(), 4, 'Bueno para empezar', 'Contraté el plan más económico para mi portafolio. Cumple de sobra por el precio; solo me gustaría que incluyera más cuentas de correo.', false, 5],
            [$users[4], null, 5, 'Atención en español y en soles', 'Por fin un proveedor que factura en soles y atiende en español. Compré dominio .pe y hosting en una sola orden y todo quedó activo al instante.', false, 4],
            [$users[5], $webdev->first(), 4, 'Web corporativa a tiempo', 'El paquete de web corporativa se entregó en las semanas prometidas. Las rondas de revisión alcanzaron bien para dejar todo como quería.', false, 3],
            [$users[6], $hosting[2] ?? $hosting->first(), 5, 'Soporte que sí resuelve', 'Tuve un problema con mis correos un feriado y me lo resolvieron en menos de una hora. Los backups diarios me dan tranquilidad.', false, 2],
            [$users[7], $systems[1] ?? $systems->first(), 4, 'Reservas online funcionando', 'El sistema de reservas nos ordenó la agenda del consultorio. La instalación estuvo incluida y la capacitación fue clara.', false, 1],
            // Pendiente: aparece en /admin/resenas para moderar.
            [$users[0], $vps[1] ?? $vps->first(), 5, 'Escalé sin migrar de nuevo', 'Subí de plan VPS desde el área de cliente y el cambio fue transparente. Escribo esta reseña desde el servidor nuevo.', false, 0, ReviewStatus::Pending],
            // Rechazada: ejemplo de moderación (no se muestra en público).
            [$users[1], null, 1, 'No me gustó nada', 'Reseña de ejemplo rechazada por el equipo de moderación para demostrar el flujo de revisión.', false, 8, ReviewStatus::Rejected, 'Duplicada / sin detalle de una compra real.'],
        ];

        foreach ($reviews as $row) {
            [$user, $product, $rating, $title, $body, $featured, $daysAgo] = $row;
            $status = $row[7] ?? ReviewStatus::Approved;
            $note = $row[8] ?? null;

            Review::updateOrCreate(
                ['user_id' => $user->id, 'product_id' => $product?->id],
                [
                    'rating' => $rating,
                    'title' => $title,
                    'body' => $body,
                    'status' => $status->value,
                    'is_featured' => $featured,
                    'admin_note' => $note,
                    'created_at' => now()->subDays($daysAgo),
                    'updated_at' => now()->subDays($daysAgo),
                ],
            );
        }
    }
}
