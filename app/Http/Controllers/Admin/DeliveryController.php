<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DeliverSystemRequest;
use App\Models\SystemDelivery;
use App\Services\ServiceManager;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    public function index(Request $request)
    {
        $status = DeliveryStatus::tryFrom((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));

        $deliveries = SystemDelivery::query()
            ->with(['service.user', 'product', 'version'])
            ->when($status, fn ($query) => $query->status($status))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('license_key', 'like', '%'.$q.'%')
                    ->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%'.$q.'%'))
                    ->orWhereHas('service.user', fn ($user) => $user->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'))
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.deliveries.index', [
            'deliveries' => $deliveries,
            'statuses' => DeliveryStatus::cases(),
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function show(SystemDelivery $delivery)
    {
        $delivery->load(['service.user', 'service.order', 'product.versions', 'version']);

        return view('admin.deliveries.show', [
            'delivery' => $delivery,
            'statuses' => DeliveryStatus::cases(),
        ]);
    }

    public function update(DeliverSystemRequest $request, SystemDelivery $delivery, ServiceManager $manager)
    {
        $data = $request->validated();

        $manager->deliverSystem($delivery, [
            'status' => $data['status'],
            'system_version_id' => $data['system_version_id'] ?? null,
            'download_url' => $data['download_url'] ?? null,
            'access' => [
                'url' => $data['access_url'] ?? null,
                'user' => $data['access_user'] ?? null,
                'password' => $data['access_password'] ?? null,
                'notes' => $data['access_notes'] ?? null,
            ],
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('admin.deliveries.show', $delivery)
            ->with('success', $data['status'] === DeliveryStatus::Delivered->value
                ? 'Entrega completada: el cliente ya ve la descarga/credenciales en su área.'
                : 'Entrega actualizada (sigue pendiente).');
    }
}
