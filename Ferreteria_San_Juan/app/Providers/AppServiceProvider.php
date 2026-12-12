<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En las vistas: @can('usar', 'ventas.anular'). Las rutas las protege PermisoPorRol.
        Gate::define('usar', fn (User $usuario, string $ruta) => $usuario->puedeUsar($ruta));
    }
}
