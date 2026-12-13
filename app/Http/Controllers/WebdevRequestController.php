<?php

namespace App\Http\Controllers;

use App\Enums\WebdevRequestStatus;
use App\Http\Requests\StoreWebdevRequestRequest;
use App\Models\WebdevRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WebdevRequestController extends Controller
{
    public function store(StoreWebdevRequestRequest $request)
    {
        // Honeypot: si el campo oculto "website" viene lleno es un bot.
        // Fingimos éxito para no delatar el filtro; no se guarda nada.
        if (trim((string) ($request->validated('website') ?? '')) !== '') {
            return $this->done($request, null);
        }

        $data = $request->safe()->except('website');
        $data['status'] = WebdevRequestStatus::New->value;
        $data['ip_address'] = $request->ip();

        $webdevRequest = DB::transaction(fn () => WebdevRequest::create($data));

        return $this->done($request, $webdevRequest);
    }

    private function done(Request $request, ?WebdevRequest $webdevRequest)
    {
        $reference = $webdevRequest?->reference();

        $message = '¡Solicitud enviada! '
            .($reference !== null ? 'Tu código de seguimiento es '.$reference.'. ' : '')
            .'Un asesor te contactará en menos de 24 horas hábiles.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'reference' => $reference,
            ]);
        }

        return redirect()->route('webdev.index')->with('success', $message);
    }
}
