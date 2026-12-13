<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Service;
use App\Models\Tld;
use App\Models\User;
use App\Models\WebdevRequest;
use App\Support\SmokeTest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Instalador/mantenimiento idempotente para hosting compartido sin SSH.
 * - En local: acceso libre (php artisan serve / XAMPP).
 * - En producción: requiere ?token= coincidente con SETUP_TOKEN del .env.
 * Ejecuta migraciones y seeders idempotentes; nunca borra datos.
 */
class SetupController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = (string) config('catalog.setup_token', '');
        $provided = (string) $request->query('token', '');

        $allowed = app()->environment('local')
            || ($token !== '' && hash_equals($token, $provided));

        abort_unless($allowed, 404);

        $steps = [];
        $status = 200;

        try {
            Artisan::call('migrate', ['--force' => true]);
            $steps['Migraciones'] = trim(Artisan::output()) ?: 'Sin pendientes.';

            Artisan::call('db:seed', ['--force' => true]);
            $steps['Seeders'] = trim(Artisan::output()) ?: 'Seeders idempotentes ejecutados.';

            $steps['Conteos'] = sprintf(
                'usuarios: %d | categorías: %d | productos: %d | TLDs: %d | cotizaciones web: %d | órdenes: %d | servicios: %d | reseñas: %d',
                User::count(),
                Category::count(),
                Product::count(),
                Tld::count(),
                WebdevRequest::count(),
                Order::count(),
                Service::count(),
                Review::count(),
            );

            // Verificación autónoma (smoke): la primera vez o con ?smoke=1.
            // storage/app/smoke-report.json guarda el resultado; bórralo para re-verificar.
            $reportPath = storage_path('app/smoke-report.json');
            $report = null;

            if ($request->boolean('smoke') || ! is_file($reportPath)) {
                $report = SmokeTest::run();
                @file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            } else {
                $report = json_decode((string) @file_get_contents($reportPath), true) ?: null;
            }

            if (is_array($report)) {
                $steps['Verificación Fase '.($report['phase'] ?? '?').' (smoke)'] = SmokeTest::formatText($report)
                    ."\n\nRe-ejecutar: /setup?smoke=1".($provided !== '' ? '&token='.urlencode($provided) : '');
            }
        } catch (Throwable $e) {
            $status = 500;
            $steps['Error'] = $e->getMessage()."\n\nRevisa storage/logs/laravel.log para el detalle.";
        }

        $blocks = '';
        foreach ($steps as $title => $output) {
            $blocks .= '<h2>'.e($title).'</h2><pre>'.e($output).'</pre>';
        }

        $html = '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8">'
            .'<meta name="viewport" content="width=device-width, initial-scale=1">'
            .'<title>HostingStore · Setup</title>'
            .'<style>body{font-family:system-ui,sans-serif;max-width:860px;margin:40px auto;padding:0 16px;color:#1e293b}'
            .'pre{background:#0f172a;color:#e2e8f0;padding:14px;border-radius:8px;overflow-x:auto;white-space:pre-wrap}'
            .'h1{font-size:22px}h2{font-size:15px;margin:22px 0 6px}a{color:#2563eb}</style></head><body>'
            .'<h1>HostingStore · Instalación / mantenimiento</h1>'
            .$blocks
            .'<p><a href="/">Ir al sitio</a> · <a href="/admin">Panel admin</a> (sesión de administrador)</p>'
            .'</body></html>';

        return response($html, $status)->header('Content-Type', 'text/html; charset=UTF-8');
    }
}
