<?php

namespace App\Http\Controllers;

use App\Http\Requests\DomainSearchRequest;
use App\Models\Tld;
use App\Services\DomainAvailability;
use Illuminate\Http\Request;

class DomainController extends Controller
{
    public function index(Request $request, DomainAvailability $domains)
    {
        $tlds = Tld::active()->ordered()->get();
        $q = (string) $request->query('q', '');
        $search = null;
        $error = null;
        $selectedTld = 'com';

        // Soporte sin JavaScript: /dominios?q=... también busca.
        if ($q !== '') {
            [$label, $tld] = $domains->normalize($q);

            if ($domains->isValidLabel($label)) {
                $search = $domains->search($label, $tld) + ['label' => $label];
                $selectedTld = $search['results'][0]['tld'] ?? 'com';
            } else {
                $error = 'Ingresa un dominio válido: solo letras, números y guiones.';
            }
        }

        return view('domains.index', compact('tlds', 'q', 'search', 'error', 'selectedTld'));
    }

    public function search(DomainSearchRequest $request, DomainAvailability $domains)
    {
        [$label, $tld] = $domains->normalize((string) $request->validated('q'));

        $requestedTld = ltrim((string) ($request->validated('tld') ?? ''), '.');
        if ($requestedTld !== '') {
            $tld = $requestedTld;
        }

        if (! $domains->isValidLabel($label)) {
            $message = 'Ingresa un dominio válido: solo letras, números y guiones (sin espacios).';

            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return redirect()->route('domains.index')
                ->withErrors(['q' => $message])
                ->withInput();
        }

        $payload = $domains->search($label, $tld) + ['ok' => true, 'label' => $label];

        if ($request->expectsJson()) {
            return response()->json($payload);
        }

        return view('domains.index', [
            'tlds' => Tld::active()->ordered()->get(),
            'q' => (string) $request->validated('q'),
            'search' => $payload,
            'error' => null,
            'selectedTld' => $payload['results'][0]['tld'] ?? 'com',
        ]);
    }
}
