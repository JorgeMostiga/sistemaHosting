<?php

namespace App\Support;

use App\Enums\BillingCycle;
use App\Enums\DeliveryStatus;
use App\Enums\DomainAction;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Enums\ServiceKind;
use App\Enums\ServiceStatus;
use App\Enums\WebdevRequestStatus;
use App\Http\Controllers\WebdevRequestController;
use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\StoreWebdevRequestRequest;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Service;
use App\Models\SystemDelivery;
use App\Models\Tld;
use App\Models\User;
use App\Models\WebdevRequest;
use App\Services\Cart;
use App\Services\DomainAvailability;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Redirector;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Verificación autónoma de las Fases 2, 3, 4 y extras (sin red).
 * - Fase 2: páginas por request interno, buscador JSON, carrito con sesión en
 *   memoria y cotización con rollback.
 * - Fase 3: registro/login reales por el kernel (cookies + CSRF), checkout
 *   simulado y manual, reporte de pago, cancelación y aislamiento de órdenes.
 * - Fase 4: panel admin (catálogo, precios, TLDs, confirmar pago, aprovisionar,
 *   renovar, cotizar solicitudes, entregar sistemas, mantenimiento y 403 cliente).
 * - Extras: dominios en modo rdap con Http::fake (registrado/libre/fallback),
 *   reseñas (crear pendiente → moderar → portada → destacar → rechazar → eliminar)
 *   y avatar de perfil (subida con GD + eliminación, archivos limpiados aparte).
 * Todo lo que escribe va dentro de transacciones con rollback. Se ejecuta desde
 * /setup (automático la primera vez o con ?smoke=1) o /admin/mantenimiento y deja
 * storage/app/smoke-report.json. Borra ese archivo para forzar re-verificación.
 */
class SmokeTest
{
    public static function run(): array
    {
        $checks = [];
        $add = function (string $name, bool $ok, string $detail = '') use (&$checks): void {
            $checks[] = ['name' => $name, 'ok' => $ok, 'detail' => $detail];
        };

        $app = app();
        $originalRequest = $app->make('request');
        $originalSession = $app->bound('session.store') ? $app->make('session.store') : null;
        $originalPaymentsMode = config('catalog.payments.mode');
        $sessionIds = [];
        $avatarFiles = [];

        try {
            // 1) Páginas públicas (GET internos con el kernel real).
            $pages = [
                ['/', 'data-page="home"'],
                ['/hosting', 'data-page="hosting"'],
                ['/vps', 'data-page="vps"'],
                ['/servidores-dedicados', 'data-page="dedicated"'],
                ['/desarrollo-web', 'data-page="webdev"'],
                ['/sistemas', 'data-page="systems"'],
                ['/dominios', 'data-page="domains"'],
                ['/carrito', 'data-page="cart"'],
                ['/login', 'data-page="login"'],
                ['/registro', 'data-page="register"'],
                ['/producto/hosting-business', 'Hosting Business'],
                ['/producto/sis-pos-ventas', 'POS Ventas'],
                ['/producto/web-proyecto-a-medida', 'Cotización a medida'],
            ];

            foreach ($pages as [$path, $marker]) {
                try {
                    $request = Request::create(config('app.url').$path, 'GET');
                    $response = $app->make(Kernel::class)->handle($request);
                    $status = $response->getStatusCode();
                    $content = (string) $response->getContent();

                    if ($request->hasSession()) {
                        $sessionIds[] = $request->session()->getId();
                    }

                    $found = str_contains($content, $marker);
                    $add('GET '.$path, $status === 200 && $found, 'HTTP '.$status.($found ? '' : ' · marcador no encontrado'));
                } catch (Throwable $e) {
                    $add('GET '.$path, false, $e->getMessage());
                }
            }

            // 2) Buscador de dominios: endpoint JSON + determinismo + normalización.
            //    Se fuerza el modo simulado para que el smoke no salga a internet.
            $originalDomainMode = config('catalog.domain_search.mode');
            config(['catalog.domain_search.mode' => 'simulated']);
            try {
                $request = Request::create(config('app.url').'/dominios/buscar?q=smokecheck&tld=com', 'GET');
                $request->headers->set('Accept', 'application/json');
                $response = $app->make(Kernel::class)->handle($request);

                if ($request->hasSession()) {
                    $sessionIds[] = $request->session()->getId();
                }

                $data = json_decode((string) $response->getContent(), true);
                $ok = $response->getStatusCode() === 200
                    && ($data['ok'] ?? false)
                    && ($data['results'][0]['domain'] ?? '') === 'smokecheck.com';
                $add('GET /dominios/buscar (JSON)', $ok, 'HTTP '.$response->getStatusCode());

                $domains = $app->make(DomainAvailability::class);
                $add('Dominios: resultado determinista', $domains->search('smokecheck', 'com') === $domains->search('smokecheck', 'com'));
                $add('Dominios: normalización de URL', $domains->normalize('https://www.MiNegocio.com.pe/pagina') === ['minegocio', 'com.pe']);
            } catch (Throwable $e) {
                $add('Buscador de dominios', false, $e->getMessage());
            } finally {
                config(['catalog.domain_search.mode' => $originalDomainMode]);
            }

            // 2b) Verificación REAL (modo rdap) con Http::fake: determinista y sin red.
            $originalDomainCache = config('catalog.domain_search.cache_ttl');
            $originalWhois = config('catalog.domain_search.whois_enabled');
            try {
                config([
                    'catalog.domain_search.mode' => 'rdap',
                    'catalog.domain_search.cache_ttl' => 0,
                    'catalog.domain_search.whois_enabled' => false,
                ]);
                Cache::forget('domain:rdap-bootstrap');

                $rdapDown = false;
                Http::fake(function ($request) use (&$rdapDown) {
                    if (str_contains($request->url(), 'data.iana.org')) {
                        return Http::response(['services' => [[['com'], ['https://rdap.test/com/v1/']]]], 200);
                    }
                    if ($rdapDown) {
                        return Http::response('', 500);
                    }
                    if (str_contains($request->url(), 'smoke-taken-qa.com')) {
                        return Http::response(['events' => [['eventAction' => 'expiration', 'eventDate' => '2027-06-01T00:00:00Z']]], 200);
                    }

                    return Http::response([], 404);
                });

                $domains = $app->make(DomainAvailability::class);
                $taken = $domains->check('smoke-taken-qa', 'com');
                $free = $domains->check('smoke-free-qa', 'com');
                $add(
                    'Dominios RDAP: registrado verificado (+expiración)',
                    $taken['available'] === false && $taken['verified'] === true
                        && $taken['source'] === 'rdap' && $taken['expires_at'] === '2027-06-01',
                );
                $add('Dominios RDAP: libre verificado', $free['available'] === true && $free['verified'] === true);

                $batch = $domains->search('smoke-free-qa', 'com');
                $add(
                    'Dominios RDAP: búsqueda en lote (pool)',
                    ($batch['results'][0]['verified'] ?? false) === true && ($batch['results'][0]['available'] ?? false) === true,
                );

                $rdapDown = true;
                $down = $domains->check('smoke-fallback-qa', 'com');
                $add('Dominios RDAP: registro caído → estimado (no afirma)', $down['verified'] === false && $down['source'] === 'simulated');
            } catch (Throwable $e) {
                $add('Dominios RDAP', false, $e->getMessage());
            } finally {
                Cache::forget('domain:rdap-bootstrap');
                config([
                    'catalog.domain_search.mode' => $originalDomainMode,
                    'catalog.domain_search.cache_ttl' => $originalDomainCache,
                    'catalog.domain_search.whois_enabled' => $originalWhois,
                ]);
            }

            // 3) Carrito con sesión en memoria (no toca la sesión real).
            try {
                $app->instance('session.store', new Store('smoke', new ArraySessionHandler(120)));
                $cart = $app->make(Cart::class);

                $hosting = Product::active()->with('prices')->where('slug', 'hosting-business')->firstOrFail();
                $comTld = Tld::where('tld', 'com')->firstOrFail();

                $cart->addProduct($hosting, BillingCycle::Monthly);
                $cart->addDomain('smokecheck', $comTld, DomainAction::Register, 2);

                $totals = $cart->totals();
                $expected = round((float) $hosting->priceFor(BillingCycle::Monthly)->price + 2 * (float) $comTld->effectiveRegisterPrice(), 2);
                $add('Carrito: agregar + totales', $totals['count'] === 2 && abs($totals['total'] - $expected) < 0.01, 'total '.$totals['total'].' (esperado '.$expected.')');

                // Localizar por tipo (el orden de las líneas no debe importar).
                $lineOf = fn (string $kind) => collect($cart->lines())->firstWhere('kind', $kind);

                $cart->update($lineOf('product')['key'], BillingCycle::Annual);
                $productLine = $lineOf('product');
                $annual = (float) $hosting->priceFor(BillingCycle::Annual)->price;
                $add('Carrito: cambio de ciclo', $productLine['cycle'] === BillingCycle::Annual && abs($productLine['unit'] - $annual) < 0.01);

                $cart->update($lineOf('domain')['key'], null, 3);
                $add('Carrito: años de dominio', $lineOf('domain')['years'] === 3);

                $cart->remove($lineOf('domain')['key']);
                $add('Carrito: quitar ítem', $cart->totals()['count'] === 1);

                $throws = false;
                try {
                    $cart->addProduct(Product::where('slug', 'sis-pos-ventas')->firstOrFail(), BillingCycle::Monthly);
                } catch (InvalidArgumentException) {
                    $throws = true;
                }
                $add('Carrito: ciclo inválido rechazado', $throws);

                $cart->clear();
                $add('Carrito: vaciar', $cart->rawCount() === 0);
            } catch (Throwable $e) {
                $add('Carrito', false, $e->getMessage());
            } finally {
                if ($originalSession !== null) {
                    $app->instance('session.store', $originalSession);
                } else {
                    $app->forgetInstance('session.store');
                }
            }

            // 4) Cotización webdev: validación + persistencia (con rollback) + honeypot.
            DB::beginTransaction();
            try {
                $payload = [
                    'name' => 'Smoke Test',
                    'email' => 'smoke@hostingstore.test',
                    'phone' => '999999999',
                    'company' => 'QA',
                    'project_type' => 'web_corporativa',
                    'budget_range' => '1000_3000',
                    'deadline' => '1_mes',
                    'description' => 'Solicitud de prueba del smoke test (se revierte).',
                    'product_id' => null,
                    'website' => '',
                ];

                $make = function (array $data) use ($app): StoreWebdevRequestRequest {
                    $request = StoreWebdevRequestRequest::create('/desarrollo-web/cotizacion', 'POST', $data);
                    $request->setContainer($app)->setRedirector($app->make(Redirector::class));
                    $request->headers->set('Accept', 'application/json');
                    $request->validateResolved();

                    return $request;
                };

                $before = WebdevRequest::count();
                $response = $app->make(WebdevRequestController::class)->store($make($payload));
                $data = json_decode((string) $response->getContent(), true);
                $created = WebdevRequest::where('email', 'smoke@hostingstore.test')->exists();
                $add(
                    'Cotización: guardar + código de seguimiento',
                    ($data['ok'] ?? false) && $created && str_starts_with((string) ($data['reference'] ?? ''), 'WD-'),
                );

                $response = $app->make(WebdevRequestController::class)->store($make(['website' => 'http://bot.example'] + $payload));
                $data = json_decode((string) $response->getContent(), true);
                $add('Cotización: honeypot descarta bots en silencio', ($data['ok'] ?? false) && WebdevRequest::count() === $before + 1);

                $rejected = false;
                try {
                    $make(['name' => 'X', 'email' => 'no-email', 'description' => 'corta'] + $payload);
                } catch (ValidationException) {
                    $rejected = true;
                }
                $add('Cotización: validación rechaza datos malos', $rejected);

                $rejected = false;
                try {
                    $request = AddToCartRequest::create('/carrito/agregar', 'POST', ['kind' => 'product', 'product_id' => 999999, 'cycle' => 'monthly']);
                    $request->setContainer($app)->setRedirector($app->make(Redirector::class));
                    $request->headers->set('Accept', 'application/json');
                    $request->validateResolved();
                } catch (ValidationException) {
                    $rejected = true;
                }
                $add('Carrito: validación rechaza producto inexistente', $rejected);
            } catch (Throwable $e) {
                $add('Cotización webdev', false, $e->getMessage());
            } finally {
                DB::rollBack();
            }

            // Limpiar los throttles de invitado para que re-ejecuciones seguidas
            // (?smoke=1 dos veces en un minuto) no choquen con el rate limit.
            $guestSignature = sha1('|127.0.0.1');
            foreach (['login', 'registro', 'cotizacion', 'resenas'] as $prefix) {
                RateLimiter::clear($prefix.$guestSignature);
            }

            // Helpers de sesión real (cookies + CSRF) compartidos por Fases 3 y 4.
            $cookies = [];
            $token = null;
            $lastRequest = null;

            $send = function (string $method, string $path, array $data = [], array $files = []) use ($app, &$cookies, &$token, &$sessionIds, &$lastRequest) {
                if ($method === 'POST') {
                    $data['_token'] = $token;
                }

                $request = Request::create(config('app.url').$path, $method, $data, $cookies, $files);
                $response = $app->make(Kernel::class)->handle($request);
                $lastRequest = $request;

                foreach ($response->headers->getCookies() as $cookie) {
                    $cookies[$cookie->getName()] = $cookie->getValue();
                }

                if ($request->hasSession()) {
                    $sessionIds[] = $request->session()->getId();

                    if ($method === 'GET') {
                        // Tras login/registro el token rota: siempre refrescar con un GET.
                        $token = $request->session()->token();
                    }
                }

                return $response;
            };
            $get = fn (string $path) => $send('GET', $path);
            $post = fn (string $path, array $data) => $send('POST', $path, $data);

            // Con session.serialization=json, Store::save() convierte el ViewErrorBag
            // en array ['default' => ['format' => …, 'messages' => …]] y solo se
            // rehidrata al cargar la sesión en el siguiente request. Aceptar ambas formas.
            $errorIn = function (string $key) use (&$lastRequest): bool {
                if ($lastRequest === null || ! $lastRequest->hasSession()) {
                    return false;
                }

                $errors = $lastRequest->session()->get('errors');

                if ($errors instanceof ViewErrorBag) {
                    return $errors->has($key);
                }

                return is_array($errors) && isset($errors['default']['messages'][$key]);
            };

            // 5) Fase 3: auth + checkout + órdenes con sesión real (cookies + CSRF).
            //    Todo dentro de una transacción: al final se revierte.
            DB::beginTransaction();
            try {
                // Invitado → login (con intended).
                $response = $get('/mi-cuenta');
                $add(
                    'Auth: invitado redirigido a login',
                    $response->getStatusCode() === 302 && str_contains((string) $response->headers->get('Location'), '/login'),
                );

                // Login con credenciales malas → errores en sesión.
                $get('/login');
                $response = $post('/login', ['email' => 'smoke-client@hostingstore.test', 'password' => 'incorrecta']);
                $add(
                    'Auth: credenciales malas rechazadas',
                    $response->getStatusCode() === 302 && $lastRequest->session()->has('errors'),
                );

                // Registro real → autentica y entra al área de cliente.
                $get('/registro');
                $response = $post('/registro', [
                    'name' => 'Smoke Cliente',
                    'email' => 'smoke-client@hostingstore.test',
                    'password' => 'password123',
                    'password_confirmation' => 'password123',
                    'phone' => '999111222',
                    'terms' => '1',
                ]);
                $smokeUser = User::where('email', 'smoke-client@hostingstore.test')->first();
                $add(
                    'Registro: crea cuenta y autentica',
                    $response->getStatusCode() === 302 && $smokeUser !== null && Auth::check(),
                );

                $response = $get('/mi-cuenta');
                $add('GET /mi-cuenta', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="account-dashboard"'), 'HTTP '.$response->getStatusCode());

                // Checkout simulado: hosting mensual + dominio 1 año + POS ×2 licencias.
                config(['catalog.payments.mode' => 'simulated']);
                $hosting = Product::with('prices')->where('slug', 'hosting-business')->firstOrFail();
                $pos = Product::with('prices')->where('slug', 'sis-pos-ventas')->firstOrFail();
                $com = Tld::where('tld', 'com')->firstOrFail();

                $post('/carrito/agregar', ['kind' => 'product', 'product_id' => $hosting->id, 'cycle' => 'monthly']);
                $post('/carrito/agregar', ['kind' => 'domain', 'label' => 'smokecheck', 'tld' => 'com', 'action' => 'register', 'years' => 1]);
                $post('/carrito/agregar', ['kind' => 'product', 'product_id' => $pos->id, 'cycle' => 'one_time', 'qty' => 2]);

                $response = $get('/checkout');
                $add('GET /checkout', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="checkout"'), 'HTTP '.$response->getStatusCode());

                $response = $post('/checkout', [
                    'billing_name' => 'Smoke Cliente',
                    'billing_email' => 'smoke-client@hostingstore.test',
                    'billing_phone' => '999111222',
                    'payment_method' => 'yape',
                    'terms' => '1',
                ]);

                $order = Order::where('user_id', $smokeUser?->id)->orderByDesc('id')->first();
                $hp = $hosting->priceFor(BillingCycle::Monthly);
                $pp = $pos->priceFor(BillingCycle::OneTime);
                $expectedTotal = round((float) $hp->price + (float) $hp->setup_fee + (float) $com->effectiveRegisterPrice() + 2 * (float) $pp->price + (float) $pp->setup_fee, 2);
                $add(
                    'Checkout simulado: orden activa y total correcto',
                    $response->getStatusCode() === 302 && $order !== null
                        && $order->status === OrderStatus::Active && $order->paid_at !== null
                        && abs((float) $order->total - $expectedTotal) < 0.01,
                    $order ? 'total '.$order->total.' (esperado '.$expectedTotal.')' : 'sin orden',
                );

                $services = $order?->services()->get() ?? collect();
                $domainService = $services->firstWhere('kind', ServiceKind::Domain);
                $systemService = $services->firstWhere('kind', ServiceKind::System);
                $add(
                    'Checkout: servicios aprovisionados (auto → activo)',
                    $services->count() === 3
                        && $services->every(fn ($service) => $service->status === ServiceStatus::Active)
                        && $domainService?->expires_at !== null
                        && (int) $systemService?->qty === 2,
                    $services->count().' servicios',
                );

                $payment = $order?->payments()->first();
                $cartEmpty = empty($app->make('session.store')->get(Cart::SESSION_KEY, []));
                $add(
                    'Checkout: pago confirmado + carrito vacío',
                    $payment?->status === PaymentStatus::Confirmed && $payment->confirmed_at !== null && $cartEmpty,
                );

                $delivery = $systemService ? SystemDelivery::where('service_id', $systemService->id)->first() : null;
                $add(
                    'Sistemas: licencia emitida',
                    $delivery !== null && (int) $delivery->licenses === 2
                        && (bool) preg_match('/^[A-Z0-9]{4}(-[A-Z0-9]{4}){3}$/', $delivery->license_key),
                    $delivery?->license_key ?? '',
                );

                $response = $get('/mi-cuenta/ordenes/'.($order?->reference ?? 'HS-000000'));
                $add('GET /mi-cuenta/ordenes/{ref}', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="account-order-show"'), 'HTTP '.$response->getStatusCode());

                // Dominio ya contratado → el checkout lo rechaza sin crear orden.
                $post('/carrito/agregar', ['kind' => 'domain', 'label' => 'smokecheck', 'tld' => 'com', 'action' => 'register', 'years' => 1]);
                $get('/checkout');
                $post('/checkout', [
                    'billing_name' => 'Smoke Cliente',
                    'billing_email' => 'smoke-client@hostingstore.test',
                    'payment_method' => 'yape',
                    'terms' => '1',
                ]);
                $add(
                    'Checkout: dominio ya contratado rechazado',
                    Order::where('user_id', $smokeUser?->id)->count() === 1 && $errorIn('cart'),
                );

                // Checkout manual: orden pendiente → reporte de pago → cancelación.
                config(['catalog.payments.mode' => 'manual']);
                $post('/carrito/vaciar', []);
                $reservas = Product::with('prices')->where('slug', 'sis-reservas-citas')->firstOrFail();
                $post('/carrito/agregar', ['kind' => 'product', 'product_id' => $reservas->id, 'cycle' => 'monthly']);
                $get('/checkout');
                $post('/checkout', [
                    'billing_name' => 'Smoke Cliente',
                    'billing_email' => 'smoke-client@hostingstore.test',
                    'payment_method' => 'transfer',
                    'terms' => '1',
                ]);

                $order2 = Order::where('user_id', $smokeUser?->id)->orderByDesc('id')->first();
                $add(
                    'Checkout manual: orden pendiente sin servicios',
                    $order2 !== null && $order2->id !== $order?->id
                        && $order2->status === OrderStatus::Pending && $order2->services()->count() === 0,
                );

                $post('/mi-cuenta/ordenes/'.$order2?->reference.'/reportar-pago', ['reference' => 'OP-SMOKE-123', 'notes' => 'pago de prueba']);
                $payment2 = $order2?->payments()->first();
                $add(
                    'Órdenes: reporte de pago guardado',
                    $payment2?->reference === 'OP-SMOKE-123' && $payment2->reported_at !== null,
                );

                $post('/mi-cuenta/ordenes/'.$order2?->reference.'/cancelar', []);
                $order2?->refresh();
                $payment2?->refresh();
                $add(
                    'Órdenes: cancelación de pendiente',
                    $order2?->status === OrderStatus::Cancelled && $payment2?->status === PaymentStatus::Failed,
                );

                // Aislamiento: una referencia que no es del cliente → 404.
                $response = $get('/mi-cuenta/ordenes/HS-999999');
                $add('Órdenes: referencia ajena/inexistente → 404', $response->getStatusCode() === 404, 'HTTP '.$response->getStatusCode());

                // Reseñas: página pública + creación pendiente + duplicada rechazada.
                RateLimiter::clear('resenas'.sha1((string) $smokeUser?->id));
                $response = $get('/resenas');
                $add('GET /resenas', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="reviews"'), 'HTTP '.$response->getStatusCode());

                $post('/resenas', [
                    'rating' => '5', 'title' => 'Excelente servicio',
                    'body' => 'Smoke review: la contratación fue rápida y el soporte respondió al instante.',
                    'product_id' => (string) $hosting->id, 'website' => '',
                ]);
                $myReview = Review::where('user_id', $smokeUser?->id)->first();
                $add('Reseñas: crear queda pendiente de moderación', $myReview !== null && $myReview->status === ReviewStatus::Pending);

                $post('/resenas', [
                    'rating' => '4',
                    'body' => 'Segunda reseña del mismo producto: debe rechazarse por duplicada.',
                    'product_id' => (string) $hosting->id, 'website' => '',
                ]);
                $add('Reseñas: duplicada por producto rechazada', Review::where('user_id', $smokeUser?->id)->count() === 1 && $errorIn('product_id'));

                // Avatar: subida con recorte GD + eliminación (archivos limpiados aparte).
                if (function_exists('imagecreatetruecolor')) {
                    $avatar = UploadedFile::fake()->image('avatar.png', 160, 120);
                    $send('POST', '/mi-cuenta/avatar', [], ['avatar' => $avatar]);
                    $smokeUser?->refresh();
                    $avatarPath = $smokeUser?->avatar_path;
                    $avatarFull = $avatarPath !== null ? public_path($avatarPath) : null;
                    if ($avatarFull !== null) {
                        $avatarFiles[] = $avatarFull;
                    }
                    $add(
                        'Perfil: avatar subido a uploads/avatars',
                        $avatarPath !== null && str_starts_with($avatarPath, 'uploads/avatars/') && is_file($avatarFull),
                        (string) $avatarPath,
                    );

                    $send('POST', '/mi-cuenta/avatar/eliminar', []);
                    $smokeUser?->refresh();
                    $add('Perfil: avatar eliminado (archivo borrado)', $smokeUser?->avatar_path === null && $avatarFull !== null && ! is_file($avatarFull));
                } else {
                    $add('Perfil: avatar (GD no disponible, omitido)', true);
                }
            } catch (Throwable $e) {
                $add('Fase 3 (auth/checkout)', false, $e->getMessage());
            } finally {
                DB::rollBack();
                config(['catalog.payments.mode' => $originalPaymentsMode]);
            }

            // 6) Fase 4: panel admin con la cuenta demo (rollback al final).
            DB::beginTransaction();
            try {
                config(['catalog.payments.mode' => 'manual']);

                $admin = User::where('email', 'admin@hostingstore.test')->first();
                // El throttle de checkout autenticado usa el id del usuario: limpiar
                // el del admin para que re-ejecuciones seguidas no den 429.
                if ($admin !== null) {
                    RateLimiter::clear('checkout'.sha1((string) $admin->id));
                }

                // El usuario de la Fase 3 ya no existe (rollback): cerrar sesión y
                // entrar como admin. Tras el login, un GET 200 refresca el CSRF.
                $post('/logout', []);
                $get('/login');
                $response = $post('/login', ['email' => 'admin@hostingstore.test', 'password' => 'password']);
                $response = $get('/admin');
                $add(
                    'Admin: login + dashboard',
                    $admin !== null && $response->getStatusCode() === 200
                        && str_contains((string) $response->getContent(), 'data-page="admin-dashboard"'),
                    'HTTP '.$response->getStatusCode(),
                );

                $response = $get('/admin/productos');
                $add('GET /admin/productos', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="admin-products"'), 'HTTP '.$response->getStatusCode());

                // Crear producto hosting con ficha técnica + precio mensual.
                $category = Category::where('type', 'hosting')->orderBy('id')->firstOrFail();
                $response = $post('/admin/productos', [
                    'type' => 'hosting',
                    'category_id' => $category->id,
                    'name' => 'Smoke Hosting QA',
                    'slug' => 'smoke-hosting-qa',
                    'summary' => 'Plan de prueba del smoke test (se revierte).',
                    'provisioning_mode' => 'auto',
                    'is_active' => '1',
                    'sort_order' => '99',
                    'features_text' => "10 GB SSD\nSSL gratis",
                    'detail' => [
                        'disk_gb' => '10', 'disk_type' => 'ssd', 'email_accounts' => '5',
                        'databases' => '2', 'panel' => 'cPanel', 'backup_frequency' => 'daily',
                        'ssl_included' => '1',
                    ],
                ]);
                $qaProduct = Product::where('slug', 'smoke-hosting-qa')->first();
                $add(
                    'Admin: crear producto + ficha 1:1',
                    $response->getStatusCode() === 302 && $qaProduct !== null
                        && (int) $qaProduct->hostingPlan?->disk_gb === 10
                        && $qaProduct->features === ['10 GB SSD', 'SSL gratis'],
                );

                $post('/admin/productos/'.$qaProduct?->id.'/precios', [
                    'cycle' => 'monthly', 'price' => '19.90', 'setup_fee' => '0', 'is_active' => '1',
                ]);
                $qaProduct?->load('prices');
                $add(
                    'Admin: agregar precio mensual',
                    abs((float) ($qaProduct?->priceFor(BillingCycle::Monthly)?->price ?? 0) - 19.90) < 0.01,
                );

                $response = $get('/producto/smoke-hosting-qa');
                $add('Admin: producto nuevo visible en el sitio', $response->getStatusCode() === 200, 'HTTP '.$response->getStatusCode());

                $post('/admin/productos/'.$qaProduct?->id, [
                    'type' => 'hosting',
                    'category_id' => $category->id,
                    'name' => 'Smoke Hosting QA Editado',
                    'slug' => 'smoke-hosting-qa',
                    'provisioning_mode' => 'auto',
                    'is_active' => '1',
                    'detail' => [
                        'disk_gb' => '20', 'disk_type' => 'ssd', 'panel' => 'cPanel',
                        'backup_frequency' => 'daily', 'ssl_included' => '1',
                    ],
                ]);
                $qaProduct?->refresh();
                $add(
                    'Admin: editar producto',
                    $qaProduct?->name === 'Smoke Hosting QA Editado' && (int) $qaProduct?->hostingPlan?->disk_gb === 20,
                );

                // TLD nuevo.
                $post('/admin/tlds', [
                    'tld' => 'qa', 'category' => 'new_gtld',
                    'register_price' => '50', 'renew_price' => '60', 'transfer_price' => '55',
                    'min_years' => '1', 'max_years' => '10', 'is_active' => '1',
                ]);
                $add('Admin: crear TLD', Tld::where('tld', 'qa')->exists());

                // Orden manual del admin → confirmar pago → aprovisionamiento auto.
                $post('/carrito/vaciar', []);
                $post('/carrito/agregar', ['kind' => 'product', 'product_id' => $qaProduct?->id, 'cycle' => 'monthly']);
                $get('/checkout');
                $post('/checkout', [
                    'billing_name' => 'Admin Smoke',
                    'billing_email' => 'admin@hostingstore.test',
                    'payment_method' => 'transfer',
                    'terms' => '1',
                ]);
                $qaOrder = Order::where('user_id', $admin?->id)->orderByDesc('id')->first();
                $add(
                    'Admin: checkout manual queda pendiente',
                    $qaOrder !== null && $qaOrder->status === OrderStatus::Pending,
                );

                $post('/admin/ordenes/'.$qaOrder?->reference.'/confirmar-pago', ['notes' => 'pago verificado en smoke']);
                $qaOrder?->refresh();
                $qaPayment = $qaOrder?->payments()->first();
                $add(
                    'Admin: confirmar pago + aprovisionar',
                    $qaOrder?->status === OrderStatus::Active
                        && $qaPayment?->status === PaymentStatus::Confirmed
                        && (int) $qaPayment?->confirmed_by === (int) $admin?->id,
                );

                $response = $get('/admin/ordenes/'.$qaOrder?->reference);
                $add('GET /admin/ordenes/{ref}', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="admin-order-show"'), 'HTTP '.$response->getStatusCode());

                // Suspender → la orden pasa a provisioning; reactivar → active + fechas.
                $qaService = $qaOrder?->services()->first();
                $post('/admin/servicios/'.$qaService?->id.'/estado', ['status' => 'suspended', 'note' => 'prueba smoke']);
                $qaService?->refresh();
                $qaOrder?->refresh();
                $add(
                    'Admin: suspender servicio (orden recalculada)',
                    $qaService?->status === ServiceStatus::Suspended && $qaOrder?->status === OrderStatus::Provisioning,
                );

                $post('/admin/servicios/'.$qaService?->id.'/estado', ['status' => 'active']);
                $qaService?->refresh();
                $qaOrder?->refresh();
                $add(
                    'Admin: activar servicio completa vencimiento',
                    $qaService?->status === ServiceStatus::Active && $qaService?->expires_at !== null
                        && $qaOrder?->status === OrderStatus::Active,
                );

                $beforeExpiry = $qaService?->expires_at?->copy();
                $post('/admin/servicios/'.$qaService?->id.'/renovar', ['periods' => '1']);
                $qaService?->refresh();
                $add(
                    'Admin: renovar servicio (+1 ciclo)',
                    $qaService?->expires_at !== null && $beforeExpiry !== null
                        && $qaService->expires_at->greaterThan($beforeExpiry),
                );

                // Solicitud web → cotizar con monto.
                $qaWebdev = WebdevRequest::create([
                    'name' => 'Smoke Web', 'email' => 'smoke-web@hostingstore.test',
                    'project_type' => 'tienda_online', 'description' => 'Solicitud de prueba del smoke (se revierte).',
                    'status' => WebdevRequestStatus::New,
                ]);
                $post('/admin/solicitudes-web/'.$qaWebdev->id, [
                    'status' => 'quoted', 'quoted_amount' => '2500', 'admin_notes' => 'Cotización smoke',
                ]);
                $qaWebdev->refresh();
                $add(
                    'Admin: cotizar solicitud web',
                    $qaWebdev->status === WebdevRequestStatus::Quoted
                        && abs((float) $qaWebdev->quoted_amount - 2500) < 0.01
                        && $qaWebdev->quoted_at !== null,
                );

                // Entrega de sistema: comprar POS (manual) → confirmar → entregar.
                $post('/carrito/vaciar', []);
                $post('/carrito/agregar', ['kind' => 'product', 'product_id' => $pos->id, 'cycle' => 'one_time', 'qty' => '1']);
                $get('/checkout');
                $post('/checkout', [
                    'billing_name' => 'Admin Smoke',
                    'billing_email' => 'admin@hostingstore.test',
                    'payment_method' => 'transfer',
                    'terms' => '1',
                ]);
                $qaOrder2 = Order::where('user_id', $admin?->id)->orderByDesc('id')->first();
                $post('/admin/ordenes/'.$qaOrder2?->reference.'/confirmar-pago', []);
                $qaDelivery = SystemDelivery::where('service_id', $qaOrder2?->services()->first()?->id)->first();
                $post('/admin/entregas/'.$qaDelivery?->id, [
                    'status' => 'delivered',
                    'download_url' => 'https://example.com/pos-qa.zip',
                    'access_user' => 'demo', 'access_password' => 'clave',
                ]);
                $qaDelivery?->refresh();
                $add(
                    'Admin: entregar sistema (licencia + credenciales)',
                    $qaDelivery?->status === DeliveryStatus::Delivered
                        && $qaDelivery?->delivered_at !== null
                        && ($qaDelivery?->access['user'] ?? '') === 'demo',
                );

                // Reseñas: moderación completa (pendiente → aprobada → portada → destacada → rechazada → eliminada).
                $client = User::where('email', 'cliente@hostingstore.test')->first();
                $qaReview = Review::create([
                    'user_id' => $client?->id, 'product_id' => null, 'rating' => 5,
                    'title' => 'Reseña QA', 'body' => 'SMOKE-REVIEW-XYZ: reseña de prueba del smoke test (se revierte).',
                    'status' => ReviewStatus::Pending,
                ]);
                $response = $get('/admin/resenas');
                $add('GET /admin/resenas', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="admin-reviews"'), 'HTTP '.$response->getStatusCode());

                $post('/admin/resenas/'.$qaReview->id.'/estado', ['status' => 'approved']);
                $qaReview->refresh();
                $add('Admin: aprobar reseña', $qaReview->status === ReviewStatus::Approved);

                $response = $get('/');
                $add('Reseñas: aprobada visible en portada (máx. 8)', str_contains((string) $response->getContent(), 'SMOKE-REVIEW-XYZ'));

                $post('/admin/resenas/'.$qaReview->id.'/destacar', []);
                $qaReview->refresh();
                $add('Admin: destacar reseña', $qaReview->is_featured === true);

                $post('/admin/resenas/'.$qaReview->id.'/estado', ['status' => 'rejected', 'admin_note' => 'QA']);
                $qaReview->refresh();
                $add('Admin: rechazar reseña (quita destacado)', $qaReview->status === ReviewStatus::Rejected && $qaReview->is_featured === false);

                $post('/admin/resenas/'.$qaReview->id.'/eliminar', []);
                $add('Admin: eliminar reseña', ! Review::whereKey($qaReview->id)->exists());

                $response = $get('/admin/mantenimiento');
                $add('GET /admin/mantenimiento', $response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'data-page="admin-maintenance"'), 'HTTP '.$response->getStatusCode());

                // Un cliente no puede entrar al panel (403).
                $post('/logout', []);
                $get('/login');
                $post('/login', ['email' => 'cliente@hostingstore.test', 'password' => 'password']);
                $response = $get('/admin');
                $add('Admin: cliente recibe 403', $response->getStatusCode() === 403, 'HTTP '.$response->getStatusCode());
            } catch (Throwable $e) {
                $add('Fase 4 (panel admin)', false, $e->getMessage());
            } finally {
                DB::rollBack();
                config(['catalog.payments.mode' => $originalPaymentsMode]);
            }
        } finally {
            // Limpieza: sesiones creadas, estado de auth y request original.
            try {
                Auth::logout();
            } catch (Throwable) {
                // sin sesión iniciada: nada que limpiar
            }

            if ($sessionIds !== []) {
                DB::table('sessions')->whereIn('id', array_unique($sessionIds))->delete();
            }

            foreach ($avatarFiles as $avatarFile) {
                if (is_file($avatarFile)) {
                    @unlink($avatarFile);
                }
            }

            $app->make('auth')->forgetGuards();
            $app->make('session')->forgetDrivers();
            $app->forgetInstance('session.store');
            $app->instance('request', $originalRequest);
        }

        $passed = count(array_filter($checks, fn (array $check) => $check['ok']));

        return [
            'phase' => 5,
            'ran_at' => now()->toDateTimeString(),
            'passed' => $passed,
            'failed' => count($checks) - $passed,
            'checks' => $checks,
        ];
    }

    public static function formatText(array $report): string
    {
        $lines = [sprintf(
            'Fase %d · %d/%d OK · %s',
            $report['phase'] ?? 0,
            $report['passed'] ?? 0,
            ($report['passed'] ?? 0) + ($report['failed'] ?? 0),
            $report['ran_at'] ?? '',
        )];

        foreach ($report['checks'] ?? [] as $check) {
            $lines[] = ($check['ok'] ? '[OK]    ' : '[FALLO] ').$check['name']
                .(($check['detail'] ?? '') !== '' ? ' — '.$check['detail'] : '');
        }

        return implode("\n", $lines);
    }
}
