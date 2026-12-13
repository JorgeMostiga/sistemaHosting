<?php

namespace App\Services;

use App\Enums\DeliveryStatus;
use App\Enums\ServiceKind;
use App\Enums\ServiceStatus;
use App\Models\DedicatedServer;
use App\Models\Service;
use App\Models\SystemDelivery;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fase 4: ciclo de vida de los servicios contratados desde el panel admin.
 *
 * updateStatus()  → activar/suspender/cancelar/… con lock; al activar completa
 *                   starts_at/expires_at; al cancelar un dedicado libera stock.
 *                   Siempre recalcula el estado de la orden (OrderService).
 * renew()         → extiende el vencimiento por el ciclo contratado (o años
 *                   en dominios) desde max(hoy, vencimiento actual).
 * deliverSystem() → completa la entrega de un sistema (versión, descarga,
 *                   credenciales) y activa el servicio si estaba aprovisionando.
 */
class ServiceManager
{
    public function __construct(private OrderService $orders)
    {
    }

    public function updateStatus(Service $service, ServiceStatus $status, ?string $note = null): Service
    {
        return DB::transaction(function () use ($service, $status, $note) {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();

            if ($service->status === ServiceStatus::Cancelled && $status !== ServiceStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Un servicio cancelado no puede reactivarse: el cliente debe contratar una nueva orden.',
                ]);
            }

            $meta = $service->meta ?? [];

            if ($note !== null && $note !== '') {
                $meta['status_note'] = $note;
            }

            $attributes = ['status' => $status, 'meta' => $meta];

            if ($status === ServiceStatus::Active) {
                $attributes['starts_at'] = $service->starts_at ?? now();
                $attributes['expires_at'] = $service->expires_at ?? $this->expiryFromNow($service);
            }

            // Cancelar un dedicado libera el stock reservado en la compra.
            if ($status === ServiceStatus::Cancelled
                && $service->status !== ServiceStatus::Cancelled
                && $service->kind === ServiceKind::Dedicated
                && $service->product_id !== null) {
                DedicatedServer::where('product_id', $service->product_id)
                    ->whereNotNull('stock')
                    ->increment('stock');
            }

            $service->update($attributes);

            if ($service->order !== null) {
                $this->orders->refreshOrderStatus($service->order);
            }

            return $service->fresh();
        });
    }

    public function renew(Service $service, int $periods = 1): Service
    {
        return DB::transaction(function () use ($service, $periods) {
            $service = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();

            if (! in_array($service->status, [ServiceStatus::Active, ServiceStatus::Expired, ServiceStatus::Suspended], true)) {
                throw ValidationException::withMessages([
                    'service' => 'Solo se renuevan servicios activos, vencidos o suspendidos.',
                ]);
            }

            $base = ($service->expires_at !== null && $service->expires_at->isFuture())
                ? $service->expires_at->copy()
                : now();

            if ($service->kind === ServiceKind::Domain) {
                $expires = $base->addYears(max(1, $service->years) * $periods);
            } else {
                $months = $service->cycle?->months();

                if ($months === null) {
                    throw ValidationException::withMessages([
                        'service' => 'Los servicios de pago único no se renuevan (licencia perpetua).',
                    ]);
                }

                $expires = $base->addMonths($months * $periods);
            }

            $service->update([
                'status' => ServiceStatus::Active,
                'starts_at' => $service->starts_at ?? now(),
                'expires_at' => $expires,
            ]);

            if ($service->order !== null) {
                $this->orders->refreshOrderStatus($service->order);
            }

            return $service->fresh();
        });
    }

    /**
     * @param array{status: string, system_version_id?: int|null, download_url?: string|null,
     *              access?: array<string, string>|null, notes?: string|null} $data
     */
    public function deliverSystem(SystemDelivery $delivery, array $data): SystemDelivery
    {
        return DB::transaction(function () use ($delivery, $data) {
            $delivery = SystemDelivery::whereKey($delivery->id)->lockForUpdate()->firstOrFail();

            $status = DeliveryStatus::from($data['status']);
            $access = array_filter(
                $data['access'] ?? [],
                fn ($value) => $value !== null && $value !== '',
            );

            $delivery->update([
                'system_version_id' => $data['system_version_id'] ?? $delivery->system_version_id,
                'download_url' => $data['download_url'] ?? null,
                'access' => $access !== [] ? $access : null,
                'notes' => $data['notes'] ?? null,
                'status' => $status,
                'delivered_at' => $status === DeliveryStatus::Delivered
                    ? ($delivery->delivered_at ?? now())
                    : null,
            ]);

            // Si el servicio esperaba la entrega para activarse, se activa ahora.
            $service = $delivery->service;

            if ($status === DeliveryStatus::Delivered
                && $service !== null
                && $service->status === ServiceStatus::Provisioning) {
                $this->updateStatus($service, ServiceStatus::Active, 'Entrega del sistema completada.');
            }

            return $delivery->fresh(['service', 'version']);
        });
    }

    private function expiryFromNow(Service $service): ?CarbonInterface
    {
        if ($service->kind === ServiceKind::Domain) {
            return now()->addYears(max(1, $service->years));
        }

        $months = $service->cycle?->months();

        return $months !== null ? now()->addMonths($months) : null;
    }
}
