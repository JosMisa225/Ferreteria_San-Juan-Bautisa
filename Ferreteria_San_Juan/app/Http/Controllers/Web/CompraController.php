<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compra\IndexCompraRequest;
use App\Http\Requests\Compra\StoreCompraRequest;
use App\Http\Requests\Compra\UpdateCompraRequest;
use App\Models\Compra;
use App\Queries\CompraQuery;
use App\Services\CompraService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de compras. Misma consulta y servicio que la API.
 */
class CompraController extends Controller
{
    public function __construct(
        private CompraQuery $consulta,
        private CompraService $servicio,
    ) {}

    public function index(IndexCompraRequest $request): View
    {
        $filtros = $request->filtros();
        $compras = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('compras._tabla', compact('compras', 'filtros'));
        }

        return view('compras.index', [
            'compras' => $compras,
            'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('compras.create');
    }

    public function store(StoreCompraRequest $request): RedirectResponse
    {
        $compra = $this->servicio->crear($request->validated());

        return redirect()->route('compras.show', $compra->id)
            ->with('status', 'Compra registrada. La existencia de los productos aumentó.');
    }

    public function show(int $compra): View
    {
        return view('compras.show', ['compra' => Compra::with(CompraService::RELACIONES)->findOrFail($compra)]);
    }

    public function edit(int $compra): View
    {
        return view('compras.edit', ['compra' => Compra::with(CompraService::RELACIONES)->findOrFail($compra)]);
    }

    public function update(UpdateCompraRequest $request, int $compra): RedirectResponse
    {
        $this->servicio->actualizar($compra, $request->validated());

        return redirect()->route('compras.show', $compra)->with('status', 'Compra actualizada correctamente.');
    }

    public function destroy(int $compra): RedirectResponse
    {
        $this->servicio->eliminar($compra);

        return redirect()->route('compras.index')
            ->with('status', 'Compra enviada a la papelera. Su mercadería se restó del inventario.');
    }

    public function restore(int $compra): RedirectResponse
    {
        $this->servicio->restaurar($compra);

        return redirect()->route('compras.show', $compra)
            ->with('status', 'Compra restaurada. Su mercadería se sumó de nuevo al inventario.');
    }
}
