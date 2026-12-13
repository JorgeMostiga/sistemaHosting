<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DeliveryController as AdminDeliveryController;
use App\Http\Controllers\Admin\MaintenanceController as AdminMaintenanceController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PriceController as AdminPriceController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Admin\TldController as AdminTldController;
use App\Http\Controllers\Admin\VersionController as AdminVersionController;
use App\Http\Controllers\Admin\WebdevController as AdminWebdevController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientOrderController;
use App\Http\Controllers\DomainController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\WebdevRequestController;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Sitio público (Fase 2)
|--------------------------------------------------------------------------
*/
Route::get('/', HomeController::class)->name('home');

Route::get('/hosting', [CatalogController::class, 'hosting'])->name('hosting.index');
Route::get('/vps', [CatalogController::class, 'vps'])->name('vps.index');
Route::get('/servidores-dedicados', [CatalogController::class, 'dedicated'])->name('dedicated.index');
Route::get('/desarrollo-web', [CatalogController::class, 'webdev'])->name('webdev.index');
Route::get('/sistemas', [CatalogController::class, 'systems'])->name('systems.index');
Route::get('/producto/{slug}', [CatalogController::class, 'show'])->name('product.show');

// Buscador de dominios: página + endpoint JSON (misma ruta, Accept: application/json).
Route::get('/dominios', [DomainController::class, 'index'])->name('domains.index');
Route::get('/dominios/buscar', [DomainController::class, 'search'])->name('domains.search');

// Cotización de Desarrollo Web (honeypot en el FormRequest + throttle con prefijo propio).
Route::post('/desarrollo-web/cotizacion', [WebdevRequestController::class, 'store'])
    ->middleware('throttle:6,1,cotizacion')
    ->name('webdev.request.store');

// Reseñas de clientes: listado público + envío (auth, moderación previa).
Route::get('/resenas', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('/resenas', [ReviewController::class, 'store'])
    ->middleware(['auth', 'throttle:5,1,resenas'])
    ->name('reviews.store');

// Carrito en sesión (todo POST para formularios y fetch sin spoofing de métodos).
Route::get('/carrito', [CartController::class, 'index'])->name('cart.index');
Route::post('/carrito/agregar', [CartController::class, 'add'])->name('cart.add');
Route::post('/carrito/actualizar', [CartController::class, 'update'])->name('cart.update');
Route::post('/carrito/quitar', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/carrito/vaciar', [CartController::class, 'clear'])->name('cart.clear');

/*
|--------------------------------------------------------------------------
| Autenticación de clientes (Fase 3)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1,login');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->middleware('throttle:6,1,registro');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Checkout + área de cliente (Fase 3)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])
        ->middleware('throttle:6,1,checkout')
        ->name('checkout.store');

    Route::prefix('/mi-cuenta')->name('account.')->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::get('/servicios', [AccountController::class, 'services'])->name('services');
        Route::get('/dominios', [AccountController::class, 'domains'])->name('domains');
        Route::get('/sistemas', [AccountController::class, 'systems'])->name('systems');
        Route::get('/proyectos', [AccountController::class, 'projects'])->name('projects');
        Route::get('/datos', [AccountController::class, 'profile'])->name('profile');
        Route::post('/datos', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::post('/clave', [AccountController::class, 'updatePassword'])->name('password.update');
        Route::post('/avatar', [AccountController::class, 'updateAvatar'])->name('avatar.update');
        Route::post('/avatar/eliminar', [AccountController::class, 'removeAvatar'])->name('avatar.remove');

        Route::get('/ordenes', [ClientOrderController::class, 'index'])->name('orders.index');
        Route::get('/ordenes/{order}', [ClientOrderController::class, 'show'])->name('orders.show');
        Route::post('/ordenes/{order}/cancelar', [ClientOrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/ordenes/{order}/reportar-pago', [ClientOrderController::class, 'reportPayment'])->name('orders.report-payment');
    });
});

/*
|--------------------------------------------------------------------------
| Panel de administración (Fase 4) — solo rol admin
|--------------------------------------------------------------------------
| Mutaciones por POST (misma convención del sitio: formularios y fetch sin
| spoofing de métodos). Órdenes se identifican por su referencia HS-000001.
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

    // Catálogo: productos + ficha 1:1 por tipo.
    Route::get('/productos', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/productos/crear', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/productos', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/productos/{product}/editar', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::post('/productos/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::post('/productos/{product}/estado', [AdminProductController::class, 'toggle'])->name('products.toggle');
    Route::post('/productos/{product}/eliminar', [AdminProductController::class, 'destroy'])->name('products.destroy');

    // Precios por ciclo (anidados al producto).
    Route::post('/productos/{product}/precios', [AdminPriceController::class, 'store'])->name('prices.store');
    Route::post('/productos/{product}/precios/{price}', [AdminPriceController::class, 'update'])->name('prices.update');
    Route::post('/productos/{product}/precios/{price}/eliminar', [AdminPriceController::class, 'destroy'])->name('prices.destroy');

    // Versiones de sistemas ya hechos.
    Route::post('/productos/{product}/versiones', [AdminVersionController::class, 'store'])->name('versions.store');
    Route::post('/productos/{product}/versiones/{version}/actual', [AdminVersionController::class, 'setCurrent'])->name('versions.current');
    Route::post('/productos/{product}/versiones/{version}/eliminar', [AdminVersionController::class, 'destroy'])->name('versions.destroy');

    // Categorías del catálogo.
    Route::get('/categorias', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categorias', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::post('/categorias/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::post('/categorias/{category}/eliminar', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Dominios / TLDs.
    Route::get('/tlds', [AdminTldController::class, 'index'])->name('tlds.index');
    Route::post('/tlds', [AdminTldController::class, 'store'])->name('tlds.store');
    Route::post('/tlds/{tld}', [AdminTldController::class, 'update'])->name('tlds.update');
    Route::post('/tlds/{tld}/estado', [AdminTldController::class, 'toggle'])->name('tlds.toggle');
    Route::post('/tlds/{tld}/eliminar', [AdminTldController::class, 'destroy'])->name('tlds.destroy');

    // Órdenes: confirmar pago manual, cancelar, detalle.
    Route::get('/ordenes', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('/ordenes/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('/ordenes/{order}/confirmar-pago', [AdminOrderController::class, 'confirmPayment'])->name('orders.confirm-payment');
    Route::post('/ordenes/{order}/cancelar', [AdminOrderController::class, 'cancel'])->name('orders.cancel');

    // Servicios / aprovisionamiento.
    Route::get('/servicios', [AdminServiceController::class, 'index'])->name('services.index');
    Route::get('/servicios/{service}', [AdminServiceController::class, 'show'])->name('services.show');
    Route::post('/servicios/{service}/estado', [AdminServiceController::class, 'updateStatus'])->name('services.status');
    Route::post('/servicios/{service}/renovar', [AdminServiceController::class, 'renew'])->name('services.renew');

    // Solicitudes de desarrollo web.
    Route::get('/solicitudes-web', [AdminWebdevController::class, 'index'])->name('webdev.index');
    Route::get('/solicitudes-web/{webdevRequest}', [AdminWebdevController::class, 'show'])->name('webdev.show');
    Route::post('/solicitudes-web/{webdevRequest}', [AdminWebdevController::class, 'update'])->name('webdev.update');

    // Entregas de sistemas licenciados.
    Route::get('/entregas', [AdminDeliveryController::class, 'index'])->name('deliveries.index');
    Route::get('/entregas/{delivery}', [AdminDeliveryController::class, 'show'])->name('deliveries.show');
    Route::post('/entregas/{delivery}', [AdminDeliveryController::class, 'update'])->name('deliveries.update');

    // Reseñas de clientes (moderación: aprobar/rechazar/destacar/eliminar).
    Route::get('/resenas', [AdminReviewController::class, 'index'])->name('reviews.index');
    Route::post('/resenas/{review}/estado', [AdminReviewController::class, 'updateStatus'])->name('reviews.status');
    Route::post('/resenas/{review}/destacar', [AdminReviewController::class, 'feature'])->name('reviews.feature');
    Route::post('/resenas/{review}/eliminar', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

    // Mantenimiento sin SSH (Ferozo).
    Route::get('/mantenimiento', [AdminMaintenanceController::class, 'index'])->name('maintenance.index');
    Route::post('/mantenimiento/migrar', [AdminMaintenanceController::class, 'migrate'])->name('maintenance.migrate');
    Route::post('/mantenimiento/sembrar', [AdminMaintenanceController::class, 'seed'])->name('maintenance.seed');
    Route::post('/mantenimiento/limpiar', [AdminMaintenanceController::class, 'clear'])->name('maintenance.clear');
    Route::post('/mantenimiento/optimizar', [AdminMaintenanceController::class, 'cache'])->name('maintenance.cache');
    Route::post('/mantenimiento/smoke', [AdminMaintenanceController::class, 'smoke'])->name('maintenance.smoke');
});

/*
|--------------------------------------------------------------------------
| Instalador idempotente (sin sesión ni BD previa)
|--------------------------------------------------------------------------
| Libre en local; en producción requiere ?token=SETUP_TOKEN.
| Funciona incluso con la BD vacía (primer deploy en Ferozo sin SSH): se excluyen
| sesión/CSRF/cookies porque los drivers "database" aún no tienen tablas.
*/
Route::get('/setup', SetupController::class)
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        // Laravel 13 registra PreventRequestForgery en el grupo web; VerifyCsrfToken
        // es solo una subclase legacy y excluirla NO quita el middleware real.
        PreventRequestForgery::class,
        VerifyCsrfToken::class,
        AddQueuedCookiesToResponse::class,
    ])
    ->name('setup');
