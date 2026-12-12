<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventario\IndexMovimientoRequest;
use App\Http\Requests\Inventario\StoreAjusteRequest;
use App\Http\Requests\Inventario\UpdateAjusteRequest;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\TipoMovimiento;
use App\Queries\MovimientoQuery;
use App\Services\AjusteInventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) del kardex. Misma consulta y servicio que la API.
 */
class InventarioController extends Controller
{
    public function __construct(
        private MovimientoQuery $consulta,
        private AjusteInventarioService $servicio,
    ) {}

    public function index(IndexMovimientoRequest $request): View
    {
        $filtros = $request->filtros();
        $datos = [
            'movimientos' => $this->consulta->paginar($filtros),
            'filtros' => $filtros,
            'conSaldo' => $this->consulta->conSaldo($filtros),
            'producto' => ! empty($filtros['producto_id']) ? Producto::withTrashed()->with('unidadMedida')->find($filtros['producto_id']) : null,
        ];

        if ($request->ajax()) {
            return view('inventario._tabla', $datos);
        }

        return view('inventario.index', $datos + [
            'productos' => Producto::orderBy('nombre')->get(['id', 'codigo', 'nombre']),
            'tipos' => TipoMovimiento::orderBy('id')->get(['id', 'nombre']),
        ]);
    }

    public function create(Request $request): View
    {
        return view('inventario.create', [
            'productos' => Producto::with('unidadMedida')->orderBy('nombre')->get(['id', 'codigo', 'nombre', 'existencia', 'unidad_medida_id']),
            'productoId' => $request->integer('producto_id') ?: null,
        ]);
    }

    public function store(StoreAjusteRequest $request): RedirectResponse
    {
        $movimiento = $this->servicio->crear($request->validated());

        return redirect()->route('inventario.index', ['producto_id' => $movimiento->producto_id])
            ->with('status', "Ajuste registrado. Existencia de {$movimiento->producto->nombre}: "
                .(float) $movimiento->producto->existencia.'.');
    }

    public function show(int $movimiento): View
    {
        return view('inventario.show', [
            'movimiento' => MovimientoInventario::with(AjusteInventarioService::RELACIONES)->findOrFail($movimiento),
        ]);
    }

    public function edit(int $movimiento): View|RedirectResponse
    {
        $movimiento = MovimientoInventario::with(AjusteInventarioService::RELACIONES)->findOrFail($movimiento);

        if (! $movimiento->esAjusteManual()) {
            return redirect()->route('inventario.show', $movimiento->id)
                ->withErrors(['movimiento' => "Este movimiento pertenece a {$movimiento->origen()}: solo cambia desde ese módulo."]);
        }

        return view('inventario.edit', ['movimiento' => $movimiento]);
    }

    public function update(UpdateAjusteRequest $request, int $movimiento): RedirectResponse
    {
        $this->servicio->actualizar($movimiento, $request->validated());

        return redirect()->route('inventario.show', $movimiento)->with('status', 'Motivo del ajuste actualizado.');
    }

    public function destroy(int $movimiento): RedirectResponse
    {
        $this->servicio->eliminar($movimiento);

        return redirect()->route('inventario.index')->with('status', 'Ajuste enviado a la papelera. Su efecto en la existencia se deshizo.');
    }

    public function restore(int $movimiento): RedirectResponse
    {
        $this->servicio->restaurar($movimiento);

        return redirect()->route('inventario.show', $movimiento)->with('status', 'Ajuste restaurado. Se aplicó de nuevo a la existencia.');
    }
}
