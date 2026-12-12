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
        // Solo el rol Administrador gestiona empleados y cuentas de acceso.
        Gate::define('administrar-empleados', fn (User $usuario) => $usuario->esAdministrador());
    }
}
