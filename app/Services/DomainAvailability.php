<?php

namespace App\Services;

use App\Models\Tld;
use App\Support\Format;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Buscador de dominios con verificación REAL de disponibilidad.
 * Modos (config/catalog.php → domain_search.mode):
 *  - rdap (default): consulta en vivo a los registros oficiales. Usa el bootstrap
 *    RDAP de IANA (dns.json) para encontrar el servidor RDAP de cada TLD; si el
 *    TLD no tiene RDAP (p. ej. .pe) usa WHOIS por socket (puerto 43). 200 = registrado,
 *    404 = libre. Si la red falla o la respuesta es ambigua, degrada a simulación
 *    marcada como «estimado» (verified=false) para no romper la UX.
 *  - simulated: disponibilidad determinista simulada (demo sin red).
 *  - reserved: solo la lista de reservados se marca como ocupada.
 *  - api: registrador externo (endpoint + key); si falla, cae a simulación.
 * Las consultas reales se cachean unos minutos (catalog.domain_search.cache_ttl).
 */
class DomainAvailability
{
    /**
     * Normaliza la consulta: "https://www.MiDominio.com.pe/algo" → ['midominio', 'com.pe'].
     * Devuelve [label, tld|null]; el TLD solo se respeta si existe en el catálogo.
     *
     * @return array{0: string, 1: string|null}
     */
    public function normalize(string $query): array
    {
        $q = Str::of($query)->trim()->lower()->ascii()->toString();

        if (str_contains($q, '://')) {
            $q = (string) (parse_url($q, PHP_URL_HOST) ?: $q);
        }

        $q = (string) preg_replace('/[\/?#:].*$/', '', $q);
        $q = (string) preg_replace('/^www\./', '', $q);
        $q = trim($q, '. ');

        if ($q === '') {
            return ['', null];
        }

        if (! str_contains($q, '.')) {
            return [$q, null];
        }

        [$label, $rest] = explode('.', $q, 2);
        $known = Tld::active()->pluck('tld')->all();

        return [$label, in_array($rest, $known, true) ? $rest : null];
    }

    public function isValidLabel(string $label): bool
    {
        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $label);
    }

    /**
     * Resultados para el label en las extensiones activas (la elegida primero).
     * En modo rdap las consultas RDAP van en paralelo (Http::pool).
     *
     * @return array{results: array<int, array<string, mixed>>, mode: string}
     */
    public function search(string $label, ?string $tld = null): array
    {
        $tlds = Tld::active()->ordered()->get();

        $primary = $tld !== null ? $tlds->firstWhere('tld', $tld) : null;
        $primary ??= $tlds->firstWhere('tld', 'com') ?? $tlds->first();

        if ($primary === null) {
            return ['results' => [], 'mode' => $this->mode()];
        }

        $rest = $tlds->where('tld', '!=', $primary->tld)
            ->sortByDesc(fn (Tld $t) => $t->is_featured)
            ->values();

        $max = 1 + (int) config('catalog.domain_search.max_suggestions', 8);
        $selected = collect([$primary])->concat($rest)->take($max)->values();

        $checks = $this->batchCheck($label, $selected);

        $results = $selected
            ->map(fn (Tld $t) => $this->row($label, $t, $checks[$t->tld] ?? null))
            ->values()
            ->all();

        return ['results' => $results, 'mode' => $this->mode()];
    }

    /** Fila lista para la vista y para JSON (incluye precios ya formateados). */
    public function row(string $label, Tld $tld, ?array $check = null): array
    {
        $check ??= $this->check($label, $tld->tld);
        $promo = $tld->hasActivePromo();

        return [
            'domain' => $label.'.'.$tld->tld,
            'label' => $label,
            'tld' => $tld->tld,
            'available' => $check['available'],
            'verified' => $check['verified'],
            'source' => $check['source'],
            'expires_at' => $check['expires_at'],
            'promo' => $promo,
            'register_price' => (string) $tld->effectiveRegisterPrice(),
            'renew_price' => (string) $tld->renew_price,
            'transfer_price' => (string) $tld->transfer_price,
            'register_formatted' => Format::money($tld->effectiveRegisterPrice()),
            'register_original_formatted' => $promo ? Format::money($tld->register_price) : null,
            'renew_formatted' => Format::money($tld->renew_price),
            'transfer_formatted' => Format::money($tld->transfer_price),
            'min_years' => (int) $tld->min_years,
            'max_years' => (int) $tld->max_years,
        ];
    }

    public function isAvailable(string $label, string $tld): bool
    {
        return $this->check($label, $tld)['available'];
    }

    /**
     * Verificación de un dominio concreto.
     *
     * @return array{available: bool, verified: bool, source: string, expires_at: string|null}
     */
    public function check(string $label, string $tld): array
    {
        $mode = $this->mode();

        if ($mode === 'simulated' || $mode === 'reserved') {
            return $this->simulatedResult($label, $tld);
        }

        if ($mode === 'api') {
            return $this->apiResult($label, $tld);
        }

        $key = 'domain:check:'.$label.'.'.$tld;
        $ttl = (int) config('catalog.domain_search.cache_ttl', 600);

        if ($ttl > 0) {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $result = $this->liveCheck($label, $tld, $this->rdapMap());

        if ($ttl > 0 && $result['verified']) {
            Cache::put($key, $result, $ttl);
        }

        return $result;
    }

    /**
     * Verificación en lote: RDAP concurrente con Http::pool; WHOIS secuencial
     * (solo los TLD sin RDAP, típicamente .pe/.com.pe/.io).
     *
     * @return array<string, array{available: bool, verified: bool, source: string, expires_at: string|null}>
     */
    private function batchCheck(string $label, Collection $tlds): array
    {
        if ($this->mode() !== 'rdap') {
            return $tlds->mapWithKeys(fn (Tld $t) => [$t->tld => $this->check($label, $t->tld)])->all();
        }

        $map = $this->rdapMap();
        $ttl = (int) config('catalog.domain_search.cache_ttl', 600);
        $results = [];
        $urls = [];

        foreach ($tlds as $t) {
            $cached = $ttl > 0 ? Cache::get('domain:check:'.$label.'.'.$t->tld) : null;

            if (is_array($cached)) {
                $results[$t->tld] = $cached;
                continue;
            }

            $base = $this->rdapBase($map, $t->tld);

            if ($base !== null) {
                $urls[$t->tld] = $base.'/domain/'.$label.'.'.$t->tld;
            } else {
                $results[$t->tld] = $this->whoisCheck($label, $t);
            }
        }

        if ($urls !== []) {
            $timeout = (int) config('catalog.domain_search.timeout', 6);

            $responses = Http::pool(fn (Pool $pool) => collect($urls)->map(
                fn (string $url, string $tld) => $pool->as($tld)
                    ->timeout($timeout)
                    ->withHeaders(['Accept' => 'application/rdap+json'])
                    ->get($url)
            )->all());

            foreach ($urls as $tld => $url) {
                $response = $responses[$tld] ?? null;
                // Un fallo de conexión llega como excepción, no como Response.
                $result = $response instanceof Response ? $this->interpretRdap($response) : null;
                $result ??= $this->whoisCheck($label, $tlds->firstWhere('tld', $tld));

                if ($ttl > 0 && $result['verified']) {
                    Cache::put('domain:check:'.$label.'.'.$tld, $result, $ttl);
                }

                $results[$tld] = $result;
            }
        }

        return $results;
    }

    /** Consulta individual en vivo: RDAP del registro y, si no concluye, WHOIS. */
    private function liveCheck(string $label, string $tld, array $map): array
    {
        $base = $this->rdapBase($map, $tld);

        if ($base !== null) {
            try {
                $response = Http::timeout((int) config('catalog.domain_search.timeout', 6))
                    ->withHeaders(['Accept' => 'application/rdap+json'])
                    ->get($base.'/domain/'.$label.'.'.$tld);

                $result = $this->interpretRdap($response);

                if ($result !== null) {
                    return $result;
                }
            } catch (Throwable) {
                // Red bloqueada o timeout: probamos WHOIS.
            }
        }

        return $this->whoisCheck($label, Tld::where('tld', $tld)->first());
    }

    /** 200 = registrado (con fecha de expiración si viene); 404 = libre; otro = ambiguo. */
    private function interpretRdap(Response $response): ?array
    {
        if ($response->status() === 404) {
            return ['available' => true, 'verified' => true, 'source' => 'rdap', 'expires_at' => null];
        }

        if ($response->status() === 200) {
            $expires = null;

            foreach ((array) $response->json('events', []) as $event) {
                if (($event['eventAction'] ?? '') === 'expiration') {
                    $expires = substr((string) ($event['eventDate'] ?? ''), 0, 10) ?: null;
                }
            }

            return ['available' => false, 'verified' => true, 'source' => 'rdap', 'expires_at' => $expires];
        }

        return null; // 403/429/5xx: no concluyente (p. ej. rate limit del registro)
    }

    /** WHOIS por socket (puerto 43) para TLD sin RDAP (.pe, .com.pe, …). */
    private function whoisCheck(string $label, ?Tld $tld): array
    {
        $fallback = $this->simulatedResult($label, $tld?->tld ?? '');

        if (! (bool) config('catalog.domain_search.whois_enabled', true) || $tld === null) {
            return $fallback;
        }

        $servers = (array) config('catalog.domain_search.whois_servers', []);
        $server = $tld->whois_server ?: ($servers[$tld->tld] ?? 'whois.nic.'.$tld->tld);
        $domain = $label.'.'.$tld->tld;

        $text = $this->whoisQuery($server, $domain, (int) config('catalog.domain_search.whois_timeout', 4));

        if ($text === null || trim($text) === '') {
            return $fallback;
        }

        $lower = mb_strtolower($text);
        $freePatterns = [
            'no match for', 'not found', 'no object found', 'no data found',
            'no entries found', 'status: free', 'status: available',
            'is available for registration', 'not registered',
        ];

        foreach ($freePatterns as $pattern) {
            if (str_contains($lower, $pattern)) {
                return ['available' => true, 'verified' => true, 'source' => 'whois', 'expires_at' => null];
            }
        }

        if (preg_match('/domain name:\s*'.preg_quote($domain, '/').'/i', $text) === 1) {
            return ['available' => false, 'verified' => true, 'source' => 'whois', 'expires_at' => null];
        }

        return $fallback; // Respuesta ambigua: no afirmamos disponibilidad.
    }

    private function whoisQuery(string $server, string $domain, int $timeout): ?string
    {
        try {
            $socket = @fsockopen($server, 43, $errno, $errstr, $timeout);

            if ($socket === false) {
                return null;
            }

            stream_set_timeout($socket, $timeout);
            fwrite($socket, $domain."\r\n");

            $text = '';
            while (! feof($socket) && strlen($text) < 16384) {
                $chunk = fread($socket, 4096);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $text .= $chunk;
            }

            fclose($socket);

            return $text;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Mapa TLD → servidor RDAP desde el bootstrap oficial de IANA (RFC 9224),
     * cacheado 24 h. Si no hay red, usa el mapa de respaldo de config/catalog.php.
     */
    private function rdapMap(): array
    {
        $fallback = (array) config('catalog.domain_search.rdap_fallback', []);

        try {
            $map = Cache::remember('domain:rdap-bootstrap', 86400, function () {
                $response = Http::timeout(8)->get((string) config('catalog.domain_search.bootstrap_url'));

                if (! $response->successful()) {
                    return [];
                }

                $map = [];
                foreach ((array) $response->json('services', []) as $service) {
                    // Formato RFC 8521: [ [tlds…], [urls…] ].
                    $names = (array) ($service[0] ?? []);
                    $base = rtrim((string) (($service[1] ?? [])[0] ?? ''), '/');

                    if ($base === '') {
                        continue;
                    }

                    foreach ($names as $name) {
                        $map[strtolower((string) $name)] = $base;
                    }
                }

                return $map;
            });

            if (is_array($map) && $map !== []) {
                return $map + $fallback;
            }
        } catch (Throwable) {
            // Sin salida a internet: mapa de respaldo.
        }

        return $fallback;
    }

    private function rdapBase(array $map, string $tld): ?string
    {
        if (isset($map[$tld])) {
            return $map[$tld];
        }

        // TLD de segundo nivel (com.pe): el registro del sufijo padre también sirve.
        if (str_contains($tld, '.')) {
            $parent = substr($tld, strpos($tld, '.') + 1);
            if (isset($map[$parent])) {
                return $map[$parent];
            }
        }

        return null;
    }

    private function simulatedResult(string $label, string $tld): array
    {
        return [
            'available' => $this->simulatedAvailable($label, $tld),
            'verified' => false,
            'source' => 'simulated',
            'expires_at' => null,
        ];
    }

    /** Determinista: crc32b(label.tld) — ~68% disponibles, misma respuesta siempre. */
    private function simulatedAvailable(string $label, string $tld): bool
    {
        $reserved = (array) config('catalog.domain_search.reserved', []);

        if (in_array($label, $reserved, true) || mb_strlen($label) <= 3) {
            return false;
        }

        if ($this->mode() === 'reserved') {
            return true;
        }

        return hexdec(hash('crc32b', $label.'.'.$tld)) % 100 < 68;
    }

    private function apiResult(string $label, string $tld): array
    {
        $endpoint = (string) config('catalog.domain_search.api_endpoint', '');

        if ($endpoint !== '') {
            try {
                $key = (string) config('catalog.domain_search.api_key', '');

                $response = Http::timeout(6)
                    ->when($key !== '', fn ($http) => $http->withHeaders(['Authorization' => 'Bearer '.$key]))
                    ->get($endpoint, ['domain' => $label.'.'.$tld]);

                if ($response->successful() && $response->json('available') !== null) {
                    return [
                        'available' => (bool) $response->json('available'),
                        'verified' => true,
                        'source' => 'api',
                        'expires_at' => null,
                    ];
                }
            } catch (Throwable) {
                // Registrador caído: degradamos a simulación para no romper la UX.
            }
        }

        return $this->simulatedResult($label, $tld);
    }

    private function mode(): string
    {
        return (string) config('catalog.domain_search.mode', 'rdap');
    }
}
