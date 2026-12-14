<?php

namespace App\Providers;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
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

        // El catálogo del POS se reutiliza en ventas, cotizaciones y pedidos: trae sus categorías
        // aquí para no repetir la consulta en cada controlador (solo si la vista no las recibió).
        View::composer('ventas._catalogo', function ($vista) {
            if (! isset($vista->getData()['categorias'])) {
                $vista->with('categorias', Categoria::orderBy('nombre')->get(['id', 'nombre']));
            }
        });
    }
}
