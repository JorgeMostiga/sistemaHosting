<?php

namespace App\Providers;

use App\Services\Cart;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // El carrito vive en el store de sesión activo (StartSession usa el mismo
        // instance 'session.store'), lo que permite testearlo con ArraySessionHandler.
        $this->app->bind(Cart::class, fn ($app) => new Cart($app->make('session.store')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // @money($amount) → S/ 1,234.50 (moneda de config/catalog.php)
        Blade::directive('money', fn (string $expression) => '<?php echo \App\Support\Format::money('.$expression.'); ?>');

        // Paginación con Bootstrap 5 (la UI no usa Tailwind).
        Paginator::useBootstrapFive();
    }
}
