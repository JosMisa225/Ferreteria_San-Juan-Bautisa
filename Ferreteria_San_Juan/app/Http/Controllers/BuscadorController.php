<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuscarRequest;
use App\Queries\BuscadorQuery;
use Illuminate\Http\JsonResponse;

/**
 * Resultados de los buscadores de los formularios. Lo usan la web (con la
 * sesión) y la API (con token): responde JSON en los dos casos.
 * Cada resultado: { id, texto, detalle, datos }.
 */
class BuscadorController extends Controller
{
    public function __construct(private BuscadorQuery $consulta) {}

    /** GET /buscar/clientes?q= */
    public function clientes(BuscarRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->consulta->clientes($request->texto())]);
    }

    /** GET /buscar/productos?q=&proveedor_id= — con proveedor, solo lo de sus categorías. */
    public function productos(BuscarRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->consulta->productos(
            $request->texto(),
            $request->filled('proveedor_id') ? (int) $request->validated('proveedor_id') : null,
        )]);
    }

    /** GET /buscar/catalogo?q=&categoria_id=&page= — tarjetas del punto de venta. */
    public function catalogo(BuscarRequest $request): JsonResponse
    {
        return response()->json($this->consulta->catalogo(
            $request->texto(),
            $request->filled('categoria_id') ? (int) $request->validated('categoria_id') : null,
            (int) $request->validated('page', 1),
        ));
    }

    /** GET /buscar/proveedores?q= */
    public function proveedores(BuscarRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->consulta->proveedores($request->texto())]);
    }

    /** GET /buscar/marcas?q= — para la marca del producto. */
    public function marcas(BuscarRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->consulta->marcas($request->texto())]);
    }

    /** GET /buscar/direcciones?cliente_id= — todas las del cliente. */
    public function direcciones(BuscarRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->consulta->direcciones($request->validated('cliente_id'))]);
    }
}
