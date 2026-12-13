<?php

namespace Database\Seeders;

use App\Enums\BillingCycle;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ServiceKind;
use App\Enums\ServiceStatus;
use App\Enums\WebdevRequestStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\SystemDelivery;
use App\Models\Tld;
use App\Models\User;
use App\Models\WebdevRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orden demo para el cliente de ejemplo: deja el área de cliente poblada
 * (hosting + dominio + sistema con licencia entregada + proyecto cotizado).
 * Idempotente: solo se crea si el cliente demo no tiene órdenes.
 */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::where('email', 'cliente@hostingstore.test')->first();

        if (! $user || $user->orders()->exists()) {
            return;
        }

        $hosting = Product::where('slug', 'hosting-business')->with('prices')->first();
        $system = Product::where('slug', 'sis-pos-ventas')->with(['prices', 'softwareSystem.versions'])->first();
        $com = Tld::where('tld', 'com')->first();

        if (! $hosting || ! $system || ! $com) {
            return;
        }

        DB::transaction(function () use ($user, $hosting, $system, $com) {
            $hostingPrice = $hosting->priceFor(BillingCycle::Annual);
            $systemPrice = $system->priceFor(BillingCycle::OneTime);
            $domainUnit = (float) $com->effectiveRegisterPrice();
            $paidAt = now()->subMonth();

            $subtotal = round((float) $hostingPrice->price + $domainUnit + (float) $systemPrice->price, 2);
            $setup = round((float) $hostingPrice->setup_fee + (float) $systemPrice->setup_fee, 2);

            $order = Order::create([
                'user_id' => $user->id,
                'reference' => 'TMP-'.Str::random(16),
                'status' => OrderStatus::Active,
                'currency' => config('catalog.currency', 'PEN'),
                'subtotal' => $subtotal,
                'setup_total' => $setup,
                'total' => round($subtotal + $setup, 2),
                'billing_name' => $user->name,
                'billing_email' => $user->email,
                'billing_country' => 'PE',
                'paid_at' => $paidAt,
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
            $order->update(['reference' => $order->referenceCode()]);
            $order->forceFill(['created_at' => $paidAt, 'updated_at' => $paidAt])->save();

            $hostingItem = $order->items()->create([
                'kind' => 'product',
                'product_id' => $hosting->id,
                'name' => $hosting->name,
                'description' => 'Anual · Hosting',
                'cycle' => BillingCycle::Annual->value,
                'qty' => 1,
                'unit_price' => $hostingPrice->price,
                'setup_fee' => $hostingPrice->setup_fee,
                'renewal_price' => $hostingPrice->effectiveRenewalPrice(),
                'line_total' => round((float) $hostingPrice->price + (float) $hostingPrice->setup_fee, 2),
                'meta' => ['type' => 'hosting', 'slug' => $hosting->slug, 'provisioning_mode' => 'auto'],
            ]);

            $domainItem = $order->items()->create([
                'kind' => 'domain',
                'tld_id' => $com->id,
                'name' => 'cliente-demo.com',
                'description' => 'Registro · 1 año',
                'years' => 1,
                'qty' => 1,
                'unit_price' => $domainUnit,
                'renewal_price' => $com->renew_price,
                'line_total' => $domainUnit,
                'meta' => ['action' => 'register', 'label' => 'cliente-demo', 'tld' => 'com'],
            ]);

            $systemItem = $order->items()->create([
                'kind' => 'product',
                'product_id' => $system->id,
                'name' => $system->name,
                'description' => 'Pago único · Sistemas',
                'cycle' => BillingCycle::OneTime->value,
                'qty' => 1,
                'unit_price' => $systemPrice->price,
                'setup_fee' => $systemPrice->setup_fee,
                'line_total' => round((float) $systemPrice->price + (float) $systemPrice->setup_fee, 2),
                'meta' => ['type' => 'systems', 'slug' => $system->slug, 'provisioning_mode' => 'auto', 'license_model' => 'one_time', 'delivery' => 'installation'],
            ]);

            $order->payments()->create([
                'method' => PaymentMethod::Transfer,
                'status' => PaymentStatus::Confirmed,
                'amount' => $order->total,
                'currency' => $order->currency,
                'reference' => 'DEMO-000001',
                'reported_at' => $paidAt,
                'confirmed_at' => $paidAt,
            ]);

            Service::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'order_item_id' => $hostingItem->id,
                'product_id' => $hosting->id,
                'kind' => ServiceKind::Hosting,
                'name' => $hosting->name,
                'domain_name' => 'cliente-demo.com',
                'status' => ServiceStatus::Active,
                'cycle' => BillingCycle::Annual->value,
                'price' => $hostingPrice->price,
                'renewal_price' => $hostingPrice->effectiveRenewalPrice(),
                'starts_at' => $paidAt,
                'expires_at' => $paidAt->copy()->addYear(),
                'auto_renew' => true,
                'meta' => ['provisioning_mode' => 'auto'],
            ]);

            Service::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'order_item_id' => $domainItem->id,
                'kind' => ServiceKind::Domain,
                'name' => 'cliente-demo.com',
                'domain_name' => 'cliente-demo.com',
                'status' => ServiceStatus::Active,
                'years' => 1,
                'price' => $com->renew_price,
                'renewal_price' => $com->renew_price,
                'starts_at' => $paidAt,
                'expires_at' => $paidAt->copy()->addYear(),
                'auto_renew' => true,
                'meta' => ['action' => 'register', 'tld' => 'com'],
            ]);

            $systemService = Service::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'order_item_id' => $systemItem->id,
                'product_id' => $system->id,
                'kind' => ServiceKind::System,
                'name' => $system->name,
                'status' => ServiceStatus::Active,
                'cycle' => BillingCycle::OneTime->value,
                'qty' => 1,
                'price' => $systemPrice->price,
                'starts_at' => $paidAt,
                'auto_renew' => false,
                'meta' => ['provisioning_mode' => 'auto', 'license_model' => 'one_time', 'delivery' => 'installation'],
            ]);

            SystemDelivery::create([
                'service_id' => $systemService->id,
                'product_id' => $system->id,
                'system_version_id' => $system->softwareSystem?->currentRelease()?->id,
                'license_key' => 'DEMO-POS2-4X1A-0001',
                'licenses' => 1,
                'delivery_method' => 'installation',
                'status' => DeliveryStatus::Delivered,
                'delivered_at' => $paidAt,
                'notes' => 'Instalación coordinada con el equipo técnico (datos demo).',
            ]);

            if (! $user->webdevRequests()->exists()) {
                WebdevRequest::create([
                    'user_id' => $user->id,
                    'product_id' => Product::where('slug', 'web-corporativa')->value('id'),
                    'name' => $user->name,
                    'email' => $user->email,
                    'project_type' => 'web_corporativa',
                    'budget_range' => '1000_3000',
                    'deadline' => '1_mes',
                    'description' => 'Sitio institucional con blog y formulario de contacto para mi negocio (solicitud demo).',
                    'status' => WebdevRequestStatus::Quoted,
                ]);
            }
        });
    }
}
