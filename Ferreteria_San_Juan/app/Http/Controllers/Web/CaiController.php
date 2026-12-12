<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cai\IndexCaiRequest;
use App\Http\Requests\Cai\StoreCaiRequest;
use App\Http\Requests\Cai\UpdateCaiRequest;
use App\Models\Cai;
use App\Queries\CaiQuery;
use App\Services\CaiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de CAI. Misma consulta y servicio que la API.
 */
class CaiController extends Controller
{
    public function __construct(
        private CaiQuery $consulta,
        private CaiService $servicio,
    ) {}

    public function index(IndexCaiRequest $request): View
    {
        $filtros = $request->filtros();
        $cais = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('cai._tabla', compact('cais', 'filtros'));
        }

        return view('cai.index', compact('cais', 'filtros'));
    }

    public function create(): View
    {
        return view('cai.create', ['cai' => new Cai([
            'establecimiento' => '000',
            'punto_emision' => '001',
            'tipo_documento' => Cai::TIPO_FACTURA,
            'rango_inicial' => 1,
            'activo' => true,
        ])]);
    }

    public function store(StoreCaiRequest $request): RedirectResponse
    {
        $cai = $this->servicio->crear($request->validated());

        return redirect()->route('cai.show', $cai->id)->with('status', 'CAI registrado correctamente.');
    }

    public function show(int $cai): View
    {
        $cai = Cai::conUso()->findOrFail($cai);

        return view('cai.show', [
            'cai' => $cai,
            'facturas' => $cai->facturas()->with('venta')->orderByDesc('correlativo')->limit(10)->get(),
        ]);
    }

    public function edit(int $cai): View
    {
        return view('cai.edit', ['cai' => Cai::conUso()->findOrFail($cai)]);
    }

    public function update(UpdateCaiRequest $request, int $cai): RedirectResponse
    {
        $this->servicio->actualizar($cai, $request->validated());

        return redirect()->route('cai.show', $cai)->with('status', 'CAI actualizado correctamente.');
    }

    public function activar(int $cai): RedirectResponse
    {
        $this->servicio->activar($cai);

        return back()->with('status', 'CAI activado. Las nuevas facturas usarán este CAI.');
    }

    public function destroy(int $cai): RedirectResponse
    {
        $this->servicio->eliminar($cai);

        return redirect()->route('cai.index')->with('status', 'CAI enviado a la papelera.');
    }

    public function restore(int $cai): RedirectResponse
    {
        $this->servicio->restaurar($cai);

        return redirect()->route('cai.show', $cai)->with('status', 'CAI restaurado (inactivo).');
    }
}
