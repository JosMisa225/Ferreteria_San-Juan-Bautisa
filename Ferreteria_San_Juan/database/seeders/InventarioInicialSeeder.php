<?php

namespace Database\Seeders;

use App\Models\Producto;
use App\Models\User;
use App\Services\InventarioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Existencia inicial de prueba (solo entorno local): un movimiento
 * "Ajuste positivo" por producto, de 5 veces su existencia mínima.
 * Pasa por InventarioService, así existencia y kardex coinciden.
 * Solo toca productos sin movimientos: no se duplica al repetirlo.
 */
class InventarioInicialSeeder extends Seeder
{
    public const FECHA = '2026-11-30 08:00:00';

    public function run(InventarioService $inventario): void
    {
        $admin = User::where('email', config('ferreteria.admin.email'))->firstOrFail();

        try {
            Auth::setUser($admin);
            Carbon::setTestNow(self::FECHA); // fecha fija y reproducible del inventario inicial

            DB::transaction(function () use ($inventario) {
                $productos = Producto::whereDoesntHave('movimientos')->orderBy('id')->lockForUpdate()->get();
                foreach ($productos as $producto) {
                    $inventario->registrar(
                        $producto,
                        'Ajuste positivo',
                        max(5, (float) $producto->existencia_minima * 5),
                        observacion: 'Inventario inicial de prueba',
                    );
                }
            });
        } finally {
            Carbon::setTestNow();
            Auth::forgetGuards();
        }
    }
}
