<?php

namespace App\Services;

use App\Enums\BillingCycle;
use App\Enums\DeliveryStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use App\Enums\ServiceKind;
use App\Enums\ServiceStatus;
use App\Enums\WebdevRequestStatus;
use App\Models\DedicatedServer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\SystemDelivery;
use App\Models\User;
use App\Models\WebdevRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Checkout y ciclo de vida de la orden (Fase 3).
 *
 * place()      → crea order + items + payment dentro de DB::transaction
 *                (precios rehidratados del carrito, stock dedicado con lock).
 * markPaid()   → confirma el pago y aprovisiona: auto → active, manual → provisioning.
 * cancel()     → solo pendientes; devuelve stock dedicado.
 * reportPayment() → el cliente reporta su nº de operación (pago manual).
 *
 * config('catalog.payments.mode'):
 *   manual    → la orden queda pending hasta que el admin confirme (Fase 4).
 *   simulated → el pago se confirma al instante (demo sin pasarela).
 */
class OrderService
{
    public function place(User $user, array $data, Cart $cart): Order
    {
        return DB::transaction(function () use ($user, $data, $cart) {
            $lines = $cart->lines();

            if ($lines === []) {
                throw ValidationException::withMessages([
                    'cart' => 'Tu carrito está vacío. Agrega un plan o dominio antes de pagar.',
                ]);
            }

            // Stock de dedicados bajo lock + dominios ya contratados en la plataforma.
            $domainNames = [];

            foreach ($lines as $line) {
                if ($line['kind'] === 'domain') {
                    $domainNames[] = $line['name'];

                    continue;
                }

                if ($line['product']->type === ProductType::Dedicated) {
                    $detail = DedicatedServer::where('product_id', $line['product']->id)
                        ->lockForUpdate()
                        ->first();

                    if ($detail && ! $detail->inStock()) {
                        throw ValidationException::withMessages([
                            'cart' => '«'.$line['product']->name.'» no tiene stock disponible en este momento.',
                        ]);
                    }
                }
            }

            if ($domainNames !== []) {
                $taken = Service::query()
                    ->where('kind', ServiceKind::Domain->value)
                    ->whereIn('domain_name', $domainNames)
                    ->whereIn('status', ServiceStatus::occupying())
                    ->pluck('domain_name');

                if ($taken->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'cart' => 'Ya existe un servicio contratado para: '.$taken->implode(', ').'. Quita esos dominios del carrito.',
                    ]);
                }
            }

            $totals = $cart->totals();

            $order = Order::create([
                'user_id' => $user->id,
                'reference' => 'TMP-'.Str::random(16), // único temporal; se fija tras el insert
                'status' => OrderStatus::Pending,
                'currency' => config('catalog.currency', 'PEN'),
                'subtotal' => $totals['subtotal'],
                'setup_total' => $totals['setup'],
                'total' => $totals['total'],
                'billing_name' => $data['billing_name'],
                'billing_email' => $data['billing_email'],
                'billing_document' => $data['billing_document'] ?? null,
                'billing_phone' => $data['billing_phone'] ?? null,
                'billing_address' => $data['billing_address'] ?? null,
                'billing_city' => $data['billing_city'] ?? null,
                'billing_country' => $data['billing_country'] ?? 'PE',
                'notes' => $data['notes'] ?? null,
            ]);

            $order->update(['reference' => $order->referenceCode()]);

            foreach ($lines as $line) {
                $this->createItem($order, $line);
            }

            // Reservar stock de dedicados (null = ilimitado).
            foreach ($lines as $line) {
                if ($line['kind'] === 'product' && $line['product']->type === ProductType::Dedicated) {
                    DedicatedServer::where('product_id', $line['product']->id)
                        ->whereNotNull('stock')
                        ->decrement('stock');
                }
            }

            $payment = $order->payments()->create([
                'method' => $data['payment_method'],
                'status' => PaymentStatus::Pending,
                'amount' => $order->total,
                'currency' => $order->currency,
            ]);

            if (config('catalog.payments.mode') === 'simulated') {
                $this->markPaid($order, $payment);
            }

            $cart->clear();

            return $order->fresh(['items', 'payments']);
        });
    }

    /** Confirma el pago y aprovisiona los servicios de la orden. */
    public function markPaid(Order $order, Payment $payment, ?User $confirmedBy = null): Order
    {
        return DB::transaction(function () use ($order, $payment, $confirmedBy) {
            if (! $order->isPending()) {
                throw ValidationException::withMessages([
                    'order' => 'Solo se puede confirmar el pago de una orden pendiente.',
                ]);
            }

            $payment->update([
                'status' => PaymentStatus::Confirmed,
                'confirmed_at' => now(),
                'confirmed_by' => $confirmedBy?->id,
            ]);

            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

            $this->provision($order);

            return $order->fresh(['items', 'payments', 'services']);
        });
    }

    /** Cancela una orden pendiente de pago y devuelve el stock reservado. */
    public function cancel(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            if (! $order->isPending()) {
                throw ValidationException::withMessages([
                    'order' => 'Solo puedes cancelar órdenes pendientes de pago. Para servicios activos, contacta a soporte.',
                ]);
            }

            $order->loadMissing('items');

            foreach ($order->items as $item) {
                if (($item->meta['type'] ?? '') === ProductType::Dedicated->value && $item->product_id) {
                    DedicatedServer::where('product_id', $item->product_id)
                        ->whereNotNull('stock')
                        ->increment('stock');
                }
            }

            $order->payments()->where('status', PaymentStatus::Pending->value)
                ->update(['status' => PaymentStatus::Failed->value]);

            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);

            return $order->fresh(['items', 'payments']);
        });
    }

    /** El cliente reporta el nº de operación de su transferencia/Yape/Plin. */
    public function reportPayment(Order $order, string $reference, ?string $notes = null): Payment
    {
        return DB::transaction(function () use ($order, $reference, $notes) {
            $payment = $order->payments()->where('status', PaymentStatus::Pending->value)
                ->orderByDesc('id')
                ->first();

            if (! $order->isPending() || $payment === null) {
                throw ValidationException::withMessages([
                    'order' => 'Esta orden ya no admite reportes de pago.',
                ]);
            }

            $payment->update([
                'reference' => $reference,
                'reported_at' => now(),
                'notes' => $notes !== null && $notes !== '' ? $notes : $payment->notes,
            ]);

            return $payment->fresh();
        });
    }

    /**
     * Fase 4: recalcula el estado de la orden a partir de sus servicios cuando
     * el admin cambia el aprovisionamiento (activar/suspender/cancelar).
     * Solo toca órdenes ya pagadas; las pendientes/canceladas no se tocan.
     */
    public function refreshOrderStatus(Order $order): Order
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Provisioning, OrderStatus::Active], true)) {
            return $order;
        }

        $services = $order->services()->get();

        if ($services->isEmpty()) {
            return $order;
        }

        $alive = $services->reject(fn (Service $service) => $service->status === ServiceStatus::Cancelled);

        if ($alive->isEmpty()) {
            $order->update(['status' => OrderStatus::Cancelled, 'cancelled_at' => now()]);
        } elseif ($alive->every(fn (Service $service) => $service->status === ServiceStatus::Active)) {
            $order->update(['status' => OrderStatus::Active]);
        } else {
            $order->update(['status' => OrderStatus::Provisioning]);
        }

        return $order;
    }

    /* ------------------------------------------------------------------ */

    private function createItem(Order $order, array $line): OrderItem
    {
        if ($line['kind'] === 'domain') {
            return $order->items()->create([
                'kind' => 'domain',
                'tld_id' => $line['tld']->id,
                'name' => $line['name'],
                'description' => $line['detail'],
                'years' => $line['years'],
                'qty' => 1,
                'unit_price' => $line['unit'],
                'setup_fee' => 0,
                'renewal_price' => $line['renewal'],
                'line_total' => $line['total'],
                'meta' => [
                    'action' => $line['action']->value,
                    'label' => $line['label'],
                    'tld' => $line['tld']->tld,
                ],
            ]);
        }

        $product = $line['product'];
        $product->loadMissing(['softwareSystem.versions', 'category']);
        $system = $product->softwareSystem;

        return $order->items()->create([
            'kind' => 'product',
            'product_id' => $product->id,
            'name' => $product->name,
            'description' => $line['detail'],
            'cycle' => $line['cycle']->value,
            'years' => 1,
            'qty' => $line['qty'],
            'unit_price' => $line['unit'],
            'setup_fee' => $line['setup'],
            'renewal_price' => $line['renewal'],
            'line_total' => $line['total'],
            'meta' => array_filter([
                'type' => $product->type->value,
                'slug' => $product->slug,
                'provisioning_mode' => $product->provisioning_mode->value,
                'category' => $product->category?->name,
                'license_model' => $system?->license_model->value,
                'delivery' => $system?->delivery->value,
                'current_version_id' => $system?->currentRelease()?->id,
            ], fn ($value) => $value !== null),
        ]);
    }

    private function provision(Order $order): void
    {
        $order->load(['items.product']);
        $allActive = true;

        foreach ($order->items as $item) {
            $service = $item->isDomain()
                ? $this->provisionDomain($order, $item)
                : $this->provisionProduct($order, $item);

            if ($service->status !== ServiceStatus::Active) {
                $allActive = false;
            }
        }

        $order->update([
            'status' => $allActive ? OrderStatus::Active : OrderStatus::Provisioning,
        ]);
    }

    private function provisionDomain(Order $order, OrderItem $item): Service
    {
        // Sin registrador externo conectado, el registro se activa al instante solo
        // en modo simulado; en manual lo completa el equipo (Fase 4).
        $auto = config('catalog.payments.mode') === 'simulated';
        $status = $auto ? ServiceStatus::Active : ServiceStatus::Provisioning;

        return Service::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'kind' => ServiceKind::Domain,
            'name' => $item->name,
            'domain_name' => $item->name,
            'status' => $status,
            'years' => $item->years,
            'qty' => 1,
            'price' => $item->renewal_price ?? $item->unit_price,
            'renewal_price' => $item->renewal_price,
            'starts_at' => $auto ? now() : null,
            'expires_at' => $auto ? now()->addYears($item->years) : null,
            'auto_renew' => true,
            'meta' => [
                'action' => $item->meta['action'] ?? 'register',
                'tld' => $item->meta['tld'] ?? null,
            ],
        ]);
    }

    private function provisionProduct(Order $order, OrderItem $item): Service
    {
        $type = ProductType::tryFrom((string) ($item->meta['type'] ?? '')) ?? ProductType::Hosting;
        $kind = ServiceKind::fromProductType($type);
        $mode = ProvisioningMode::tryFrom((string) ($item->meta['provisioning_mode'] ?? 'manual'))
            ?? ProvisioningMode::Manual;

        // Los proyectos web siempre los gestiona el equipo; el resto según su modo.
        $status = ($kind === ServiceKind::WebDev || $mode === ProvisioningMode::Manual)
            ? ServiceStatus::Provisioning
            : ServiceStatus::Active;

        $cycle = $item->cycle;
        $months = $cycle?->months();
        $active = $status === ServiceStatus::Active;

        $meta = ['provisioning_mode' => $mode->value];

        if ($kind === ServiceKind::System) {
            $meta['license_model'] = $item->meta['license_model'] ?? 'one_time';
            $meta['delivery'] = $item->meta['delivery'] ?? 'download';
        }

        if ($kind === ServiceKind::WebDev) {
            $project = WebdevRequest::create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'product_id' => $item->product_id,
                'name' => $order->billing_name,
                'email' => $order->billing_email,
                'phone' => $order->billing_phone,
                'project_type' => 'web_corporativa',
                'description' => 'Proyecto contratado en la orden '.$order->reference.' ('.$item->name.'). '
                    .'El equipo coordinará el kickoff y el cronograma por etapas según el paquete.',
                'status' => WebdevRequestStatus::Won,
            ]);

            $meta['webdev_request_id'] = $project->id;
            $meta['reference'] = $project->reference();
        }

        $service = Service::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'product_id' => $item->product_id,
            'kind' => $kind,
            'name' => $item->name,
            'status' => $status,
            'cycle' => $cycle?->value,
            'years' => 1,
            'qty' => $item->qty,
            'price' => $item->unit_price,
            'renewal_price' => $cycle?->isRecurring() ? $item->renewal_price : null,
            'starts_at' => $active ? now() : null,
            'expires_at' => ($active && $months !== null) ? now()->addMonths($months) : null,
            'auto_renew' => $cycle?->isRecurring() ?? false,
            'meta' => $meta,
        ]);

        if ($kind === ServiceKind::System && $item->product_id !== null) {
            SystemDelivery::create([
                'service_id' => $service->id,
                'product_id' => $item->product_id,
                'system_version_id' => $item->meta['current_version_id'] ?? null,
                'license_key' => $this->licenseKey(),
                'licenses' => $item->qty,
                'delivery_method' => $item->meta['delivery'] ?? 'download',
                'status' => DeliveryStatus::Pending,
            ]);
        }

        return $service;
    }

    /** Clave de licencia XXXX-XXXX-XXXX-XXXX (única en system_deliveries). */
    private function licenseKey(): string
    {
        for ($i = 0; $i < 5; $i++) {
            $key = implode('-', str_split(strtoupper(Str::random(16)), 4));

            if (! SystemDelivery::where('license_key', $key)->exists()) {
                return $key;
            }
        }

        return implode('-', str_split(strtoupper(Str::random(24)), 4));
    }
}
