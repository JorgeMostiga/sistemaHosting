<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\SystemDelivery;
use App\Models\User;
use App\Models\WebdevRequest;
use App\Support\SmokeTest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * Mantenimiento sin SSH (hosting compartido Ferozo): migraciones, seeders,
 * cachés y verificación autónoma, todo con sesión de admin.
 * Complementa a /setup (que existe para el primer arranque con BD vacía).
 */
class MaintenanceController extends Controller
{
    public function index()
    {
        $connection = config('database.default');

        $info = [
            'PHP' => PHP_VERSION,
            'Laravel' => app()->version(),
            'Entorno' => app()->environment().(config('app.debug') ? ' · APP_DEBUG=true' : ''),
            'APP_URL' => config('app.url'),
            'Base de datos' => $connection.' · '.config('database.connections.'.$connection.'.database'),
            'Pagos' => config('catalog.payments.mode'),
            'Buscador de dominios' => config('catalog.domain_search.mode'),
        ];

        $writable = collect([
            'storage/app', 'storage/framework/views', 'storage/framework/sessions',
            'storage/framework/cache', 'storage/logs', 'bootstrap/cache',
        ])->mapWithKeys(fn (string $path) => [$path => is_writable(base_path($path))]);

        $cached = [
            'config' => is_file(base_path('bootstrap/cache/config.php')),
            'rutas' => glob(base_path('bootstrap/cache/routes-*.php')) !== [],
            'vistas' => glob(storage_path('framework/views/*.php')) !== [],
        ];

        $counts = [
            'usuarios' => User::count(),
            'productos' => Product::count(),
            'órdenes' => Order::count(),
            'servicios' => Service::count(),
            'solicitudes web' => WebdevRequest::count(),
            'entregas' => SystemDelivery::count(),
        ];

        $smoke = json_decode((string) @file_get_contents(storage_path('app/smoke-report.json')), true) ?: null;

        return view('admin.maintenance.index', [
            'info' => $info,
            'writable' => $writable,
            'cached' => $cached,
            'counts' => $counts,
            'smoke' => $smoke,
        ]);
    }

    public function migrate()
    {
        return $this->run('migrate', ['--force' => true], 'Migraciones ejecutadas.');
    }

    public function seed()
    {
        return $this->run('db:seed', ['--force' => true], 'Seeders idempotentes ejecutados (no duplican datos).');
    }

    public function clear()
    {
        return $this->run('optimize:clear', [], 'Cachés limpiadas (config, rutas, vistas, eventos y app).');
    }

    public function cache()
    {
        $output = '';

        foreach (['config:cache', 'route:cache', 'view:cache'] as $command) {
            try {
                @set_time_limit(120);
                Artisan::call($command);
                $output .= trim(Artisan::output())."\n";
            } catch (Throwable $e) {
                return redirect()->route('admin.maintenance.index')
                    ->with('error', $command.' falló: '.$e->getMessage())
                    ->with('output', $output);
            }
        }

        return redirect()->route('admin.maintenance.index')
            ->with('success', 'Cachés generadas (config, rutas y vistas compiladas).')
            ->with('output', trim($output));
    }

    public function smoke()
    {
        try {
            @set_time_limit(180);
            $report = SmokeTest::run();
            @file_put_contents(storage_path('app/smoke-report.json'), json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            $failed = $report['failed'] ?? 0;

            return redirect()->route('admin.maintenance.index')
                ->with($failed === 0 ? 'success' : 'error', 'Smoke test: '.$report['passed'].'/'.($report['passed'] + $failed).' OK.')
                ->with('output', SmokeTest::formatText($report));
        } catch (Throwable $e) {
            return redirect()->route('admin.maintenance.index')->with('error', 'Smoke test falló: '.$e->getMessage());
        }
    }

    private function run(string $command, array $params, string $ok)
    {
        try {
            @set_time_limit(180);
            Artisan::call($command, $params);
            $output = trim(Artisan::output());

            return redirect()->route('admin.maintenance.index')->with('success', $ok)->with('output', $output);
        } catch (Throwable $e) {
            return redirect()->route('admin.maintenance.index')
                ->with('error', $command.' falló: '.$e->getMessage())
                ->with('output', trim(Artisan::output()));
        }
    }
}
