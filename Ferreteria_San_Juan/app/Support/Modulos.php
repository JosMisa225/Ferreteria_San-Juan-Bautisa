<?php

namespace App\Support;

use App\Models\User;

/**
 * Módulos del sistema y sus pestañas. El menú lateral muestra solo los
 * módulos (en el orden del planteamiento del proyecto); dentro de cada
 * módulo, unas pestañas llevan a sus catálogos y paneles relacionados.
 *
 * Cada pestaña es [prefijo de ruta, texto, icono]. Solo se muestran las que
 * el rol puede usar (permiso «prefijo.index»); un módulo sin pestañas
 * visibles no aparece, y su enlace lleva a la primera pestaña visible.
 */
final class Modulos
{
    /** @var list<array{nombre:string, icono:string, pestanas:list<array{0:string,1:string,2:string}>}> */
    public const LISTA = [
        ['nombre' => 'Productos', 'icono' => 'producto', 'pestanas' => [
            ['productos', 'Productos', 'producto'],
            ['marcas', 'Marcas', 'etiqueta'],
            ['categorias', 'Categorías', 'carpeta'],
            ['unidades', 'Unidades', 'balanza'],
            ['inventario', 'Kardex', 'movimiento'],
        ]],
        ['nombre' => 'Clientes', 'icono' => 'personas', 'pestanas' => [
            ['clientes', 'Clientes', 'personas'],
        ]],
        ['nombre' => 'Cotizaciones', 'icono' => 'documento', 'pestanas' => [
            ['cotizaciones', 'Cotizaciones', 'documento'],
        ]],
        ['nombre' => 'Ventas (POS)', 'icono' => 'venta', 'pestanas' => [
            ['ventas', 'Ventas', 'venta'],
            ['cai', 'CAI', 'numeral'],
            ['metodos-pago', 'Métodos de pago', 'tarjeta'],
        ]],
        ['nombre' => 'Pedidos a domicilio', 'icono' => 'pedido', 'pestanas' => [
            ['pedidos', 'Pedidos', 'pedido'],
            ['rutas', 'Rutas', 'mapa'],
            ['vehiculos', 'Vehículos', 'camion'],
        ]],
        ['nombre' => 'Compras', 'icono' => 'entrada', 'pestanas' => [
            ['compras', 'Compras', 'entrada'],
            ['proveedores', 'Proveedores', 'empresa'],
        ]],
        ['nombre' => 'Empleados', 'icono' => 'usuario', 'pestanas' => [
            ['empleados', 'Empleados', 'usuario'],
        ]],
        ['nombre' => 'Reportes', 'icono' => 'grafica', 'pestanas' => [
            ['reportes', 'Reportes', 'grafica'],
        ]],
    ];

    /**
     * Módulos que el usuario puede ver, solo con sus pestañas permitidas.
     *
     * @return list<array{nombre:string, icono:string, pestanas:list<array{0:string,1:string,2:string}>}>
     */
    public static function visibles(User $usuario): array
    {
        $visibles = [];
        foreach (self::LISTA as $modulo) {
            $pestanas = array_values(array_filter(
                $modulo['pestanas'],
                fn ($pestana) => $usuario->can('usar', $pestana[0].'.index'),
            ));
            if ($pestanas) {
                $visibles[] = [...$modulo, 'pestanas' => $pestanas];
            }
        }

        return $visibles;
    }

    /** ¿La página actual pertenece a esta pestaña? (listado, detalle, crear, editar…) */
    public static function esActual(string $prefijo): bool
    {
        return request()->routeIs($prefijo.'.*');
    }

    /** Módulo de la página actual, o null (inicio, login…). */
    public static function actual(User $usuario): ?array
    {
        foreach (self::visibles($usuario) as $modulo) {
            foreach ($modulo['pestanas'] as [$prefijo]) {
                if (self::esActual($prefijo)) {
                    return $modulo;
                }
            }
        }

        return null;
    }
}
