<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ServiceKind;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RenewServiceRequest;
use App\Http\Requests\Admin\UpdateServiceStatusRequest;
use App\Models\Service;
use App\Services\ServiceManager;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $kind = ServiceKind::tryFrom((string) $request->query('kind', ''));
        $status = ServiceStatus::tryFrom((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));

        $services = Service::query()
            ->with(['user', 'product', 'order'])
            ->when($kind, fn ($query) => $query->kind($kind))
            ->when($status, fn ($query) => $query->where('status', $status->value))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('name', 'like', '%'.$q.'%')
                    ->orWhere('domain_name', 'like', '%'.$q.'%')
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'))
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.services.index', [
            'services' => $services,
            'kinds' => ServiceKind::cases(),
            'statuses' => ServiceStatus::cases(),
            'kind' => $kind,
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function show(Service $service)
    {
        $service->load(['user', 'order', 'product', 'delivery.version', 'orderItem']);

        return view('admin.services.show', [
            'service' => $service,
            'statuses' => ServiceStatus::cases(),
        ]);
    }

    public function updateStatus(UpdateServiceStatusRequest $request, Service $service, ServiceManager $manager)
    {
        $status = ServiceStatus::from($request->validated('status'));
        $manager->updateStatus($service, $status, $request->validated('note'));

        return redirect()->route('admin.services.show', $service)
            ->with('success', 'Servicio «'.$service->name.'» → '.$status->label().'. Estado de la orden recalculado.');
    }

    public function renew(RenewServiceRequest $request, Service $service, ServiceManager $manager)
    {
        $periods = (int) ($request->validated('periods') ?? 1);
        $service = $manager->renew($service, $periods);

        return redirect()->route('admin.services.show', $service)
            ->with('success', 'Servicio renovado: ahora vence el '.$service->expires_at?->format('d/m/Y').'.');
    }
}
