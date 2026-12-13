<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Moneda de la tienda
    |--------------------------------------------------------------------------
    */
    'currency' => env('SHOP_CURRENCY', 'PEN'),
    'currency_symbol' => 'S/',

    /*
    |--------------------------------------------------------------------------
    | Instalador web /setup (hosting compartido sin SSH)
    |--------------------------------------------------------------------------
    | En local /setup está abierto. En producción exige ?token=SETUP_TOKEN.
    | Deja SETUP_TOKEN vacío para deshabilitarlo por completo en producción.
    */
    'setup_token' => env('SETUP_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Buscador de dominios
    |--------------------------------------------------------------------------
    | mode: rdap       -> verificación REAL en vivo (RDAP de IANA + WHOIS socket
    |                     para TLD sin RDAP como .pe). Si la red falla, degrada a
    |                     simulación marcada como «estimado» (verified=false).
    |       simulated  -> disponibilidad determinista simulada (demo sin red)
    |       reserved   -> solo lista de reservados + heurística
    |       api        -> registrador externo (endpoint + key)
    */
    'domain_search' => [
        'mode' => env('DOMAIN_CHECK_MODE', 'rdap'),
        'api_endpoint' => env('DOMAIN_API_ENDPOINT'),
        'api_key' => env('DOMAIN_API_KEY'),
        'max_suggestions' => 8,
        // Verificación en vivo: timeouts cortos y caché de resultados verificados.
        'timeout' => (int) env('DOMAIN_CHECK_TIMEOUT', 6),
        'whois_timeout' => 4,
        'whois_enabled' => (bool) env('DOMAIN_WHOIS_ENABLED', true),
        'cache_ttl' => (int) env('DOMAIN_CHECK_CACHE', 600),
        'bootstrap_url' => 'https://data.iana.org/rdap/dns.json',
        // Respaldo si data.iana.org no responde (servidores verificados dic-2026).
        'rdap_fallback' => [
            'com' => 'https://rdap.verisign.com/com/v1',
            'net' => 'https://rdap.verisign.com/net/v1',
            'org' => 'https://rdap.publicinterestregistry.org/rdap',
            'dev' => 'https://pubapi.registry.google/rdap',
            'app' => 'https://pubapi.registry.google/rdap',
            'store' => 'https://rdap.radix.host/rdap',
            'online' => 'https://rdap.radix.host/rdap',
            'site' => 'https://rdap.radix.host/rdap',
        ],
        // Servidores WHOIS (puerto 43) para TLD sin RDAP o como respaldo.
        'whois_servers' => [
            'com' => 'whois.verisign-grs.com',
            'net' => 'whois.verisign-grs.com',
            'org' => 'whois.pir.org',
            'pe' => 'whois.nic.pe',
            'com.pe' => 'whois.nic.pe',
            'io' => 'whois.nic.io',
            'dev' => 'whois.nic.google',
            'app' => 'whois.nic.google',
            'store' => 'whois.nic.store',
            'online' => 'whois.nic.online',
            'site' => 'whois.nic.site',
        ],
        'reserved' => [
            'google', 'facebook', 'youtube', 'apple', 'microsoft', 'amazon',
            'whatsapp', 'instagram', 'tiktok', 'twitter', 'netflix', 'openai',
            'chatgpt', 'paypal', 'visa', 'mastercard', 'bcp', 'interbank',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagos (Fase 3)
    |--------------------------------------------------------------------------
    | mode: manual    -> la orden queda pending hasta que el admin confirme el pago.
    |       simulated -> el pago se confirma al instante (demo sin pasarela).
    | En producción usa manual hasta integrar una pasarela (Niubiz/Culqi/MercadoPago).
    | Los datos de cobro se muestran en el checkout y en la orden pendiente.
    */
    'payments' => [
        'mode' => env('PAYMENTS_MODE', 'manual'),
        'holder' => env('PAYMENTS_HOLDER', 'HostingStore S.A.C.'),
        'methods' => [
            'transfer' => [
                'accounts' => [
                    ['bank' => 'BCP', 'number' => '191-2345678-0-12', 'cci' => '00219100234567801299'],
                    ['bank' => 'BBVA', 'number' => '0011-0814-0200123456', 'cci' => '01181400020012345678'],
                ],
            ],
            'yape' => ['phone' => env('PAYMENTS_YAPE_PHONE', '999 888 777')],
            'plin' => ['phone' => env('PAYMENTS_PLIN_PHONE', '999 888 777')],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ciclos mostrados por defecto en la comparativa de planes
    |--------------------------------------------------------------------------
    */
    'default_cycles' => ['monthly', 'annual'],

];
