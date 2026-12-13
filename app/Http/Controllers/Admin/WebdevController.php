<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WebdevRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWebdevRequestRequest;
use App\Models\WebdevRequest;
use Illuminate\Http\Request;

class WebdevController extends Controller
{
    public function index(Request $request)
    {
        $status = WebdevRequestStatus::tryFrom((string) $request->query('status', ''));
        $q = trim((string) $request->query('q', ''));

        $requests = WebdevRequest::query()
            ->with(['product', 'user'])
            ->when($status, fn ($query) => $query->status($status))
            ->when($q !== '', fn ($query) => $query->where(
                fn ($where) => $where->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%')
                    ->orWhere('company', 'like', '%'.$q.'%')
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.webdev.index', [
            'requests' => $requests,
            'statuses' => WebdevRequestStatus::cases(),
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function show(WebdevRequest $webdevRequest)
    {
        $webdevRequest->load(['product', 'user', 'order']);

        return view('admin.webdev.show', [
            'webdev' => $webdevRequest,
            'statuses' => WebdevRequestStatus::cases(),
        ]);
    }

    public function update(UpdateWebdevRequestRequest $request, WebdevRequest $webdevRequest)
    {
        $data = $request->validated();

        if (($data['quoted_amount'] ?? null) !== null) {
            $data['quoted_at'] = now();
        }

        $webdevRequest->update($data);

        return redirect()->route('admin.webdev.show', $webdevRequest)
            ->with('success', 'Solicitud '.$webdevRequest->reference().' actualizada.');
    }
}
