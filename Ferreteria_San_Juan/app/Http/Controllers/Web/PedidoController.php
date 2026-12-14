<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pedido\AsignarRutaRequest;
use App\Http\Requests\Pedido\IndexPedidoRequest;
use App\Http\Requests\Pedido\NoRecibidoRequest;
use App\Http\Requests\Pedido\RutaNuevaRequest;
use App\Http\Requests\Pedido\StorePedidoRequest;
use App\Http\Requests\Pedido\UpdatePedidoRequest;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Vehiculo;
use App\Models\Venta;
use App\Queries\PedidoQuery;
use App\Services\PedidoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pantallas Blade (SSR) de pedidos. Misma consulta y servicio que la API.
 */
class PedidoController extends Controller
{
    public function __construct(
        private PedidoQuery $consulta,
        private PedidoService $servicio,
    ) {}

    public function index(IndexPedidoRequest $request): View
    {
        $filtros = $request->filtros();
        $pedidos = $this->consulta->paginar($filtros);

        if ($request->ajax()) {
            return view('pedidos._tabla', compact('pedidos', 'filtros'));
        }

        return view('pedidos.index', [
            'pedidos' => $pedidos,
            'filtros' => $filtros,
            'estados' => $this->consulta->estados(),
            'tiposEntrega' => $this->consulta->tiposEntrega(),
        ]);
    }

    /** Pedido nuevo; con ?venta=ID, la entrega de una venta de mostrador. */
    public function create(Request $request): View|RedirectResponse
    {
        $venta = null;
        $pendientes = null;
        // Si la validación falla, la venta viene en los datos anteriores del formulario.
        if ($ventaId = (int) old('venta_id', $request->query('venta'))) {
            $venta = $this->venta($ventaId);
            $pendientes = $this->servicio->pendientes($venta)->filter(fn ($cantidad) => $cantidad > 0);
            if (! $venta->estaPagada() || $pendientes->isEmpty()) {
                return redirect()->route('ventas.show', $venta->id)
                    ->withErrors(['venta' => 'Esta venta no tiene productos por entregar.']);
            }
        }

        return view('pedidos.create', [
            'pedido' => new Pedido(['cliente_id' => $venta?->cliente_id]),
            'venta' => $venta,
            'pendientes' => $pendientes,
        ] + $this->catalogos());
    }

    public function store(StorePedidoRequest $request): RedirectResponse
    {
        $pedido = $this->servicio->crear($request->validated());

        return $this->alDetalle($pedido->id, "Pedido {$pedido->codigo} registrado.");
    }

    public function show(int $pedido): View
    {
        return view('pedidos.show', [
            'pedido' => Pedido::with([...PedidoService::RELACIONES, 'cliente.persona.telefonos', 'cliente.empresa.telefonos'])->findOrFail($pedido),
            'rutas' => $this->consulta->rutasProgramadas(),
            'vehiculos' => Vehiculo::with('modelo.marca')->orderBy('placa')->get(),
        ]);
    }

    public function edit(int $pedido): View|RedirectResponse
    {
        $pedido = Pedido::with(PedidoService::RELACIONES)->findOrFail($pedido);
        if (! $pedido->tieneEstado(Pedido::RECIBIDO)) {
            return redirect()->route('pedidos.show', $pedido->id)
                ->withErrors(['pedido' => 'Solo se pueden editar pedidos en estado Recibido.']);
        }

        $venta = $pedido->esDeMostrador() ? $this->venta($pedido->venta_id) : null;
        $datos = $this->catalogos();

        return view('pedidos.edit', [
            'pedido' => $pedido,
            'venta' => $venta,
            'pendientes' => $venta ? $this->servicio->pendientes($venta, $pedido->id)->filter(fn ($cantidad) => $cantidad > 0) : null,
        ] + $datos);
    }

    public function update(UpdatePedidoRequest $request, int $pedido): RedirectResponse
    {
        $this->servicio->actualizar($pedido, $request->validated());

        return $this->alDetalle($pedido, 'Pedido actualizado.');
    }

    public function asignarRuta(AsignarRutaRequest $request, int $pedido): RedirectResponse
    {
        $ruta = $this->servicio->asignarRuta($pedido, $request->validated('ruta_id'))->ruta;

        return $this->alDetalle($pedido, $ruta ? "Pedido asignado a la ruta {$ruta->codigo}." : 'El pedido quedó sin ruta.');
    }

    public function rutaNueva(RutaNuevaRequest $request, int $pedido): RedirectResponse
    {
        $ruta = $this->servicio->asignarRutaNueva($pedido, $request->validated())->ruta;

        return $this->alDetalle($pedido, "Se creó la ruta {$ruta->codigo} con este pedido. Asigne el conductor y los repartidores en Rutas antes de iniciarla.");
    }

    public function preparar(int $pedido): RedirectResponse
    {
        $this->servicio->preparar($pedido);

        return $this->alDetalle($pedido, 'Pedido en preparación.');
    }

    public function regresar(int $pedido): RedirectResponse
    {
        $this->servicio->regresar($pedido);

        return $this->alDetalle($pedido, 'El pedido volvió a «Recibido» y sus productos regresaron al inventario.');
    }

    public function entregar(Request $request, int $pedido): RedirectResponse
    {
        $entregado = $this->servicio->entregar($pedido);
        $mensaje = $entregado->esDeMostrador()
            ? "Pedido {$entregado->codigo} entregado."
            : "Pedido {$entregado->codigo} entregado. Se generó la venta #{$entregado->venta_id}".($entregado->venta->factura ? " con factura {$entregado->venta->factura->numero()}." : ' sin factura: no hay un CAI vigente.');

        // El repartidor marca desde la ruta o desde su panel: vuelve ahí.
        return $this->volver($request->input('volver'), $entregado, $mensaje);
    }

    /** Llegaron y nadie lo recibió. Vuelve a la ruta si se marcó desde ahí. */
    public function noRecibido(NoRecibidoRequest $request, int $pedido): RedirectResponse
    {
        $marcado = $this->servicio->noRecibido($pedido, $request->validated('observacion'));
        $mensaje = "Pedido {$marcado->codigo} marcado como no recibido: queda sin cobrar y bodega puede enviarlo en otra ruta.";

        return $this->volver($request->input('volver'), $marcado, $mensaje);
    }

    /** Tras marcar una entrega: a la ruta (volver=ruta), al panel del repartidor (volver=mis-rutas) o al pedido. */
    private function volver(?string $volver, Pedido $pedido, string $mensaje): RedirectResponse
    {
        $ruta = $pedido->ruta;

        return match (true) {
            $volver === 'ruta' && $ruta !== null => redirect()->route('rutas.show', $ruta->id)->with('status', $mensaje),
            $volver === 'mis-rutas' && $ruta !== null => redirect()->to(route('rutas.index').'#ruta-'.$ruta->id)->with('status', $mensaje),
            default => $this->alDetalle($pedido->id, $mensaje),
        };
    }

    public function cancelar(int $pedido): RedirectResponse
    {
        $this->servicio->cancelar($pedido);

        return $this->alDetalle($pedido, 'Pedido cancelado.');
    }

    public function destroy(int $pedido): RedirectResponse
    {
        $this->servicio->eliminar($pedido);

        return redirect()->route('pedidos.index')->with('status', 'Pedido enviado a la papelera.');
    }

    public function restore(int $pedido): RedirectResponse
    {
        $this->servicio->restaurar($pedido);

        return $this->alDetalle($pedido, 'Pedido restaurado.');
    }

    private function alDetalle(int $id, string $mensaje): RedirectResponse
    {
        return redirect()->route('pedidos.show', $id)->with('status', $mensaje);
    }

    private function venta(int $id): Venta
    {
        return Venta::with(['estado', 'cliente.persona', 'cliente.empresa', 'detalles.producto.unidadMedida'])->findOrFail($id);
    }

    /** @return array<string, mixed> */
    private function catalogos(): array
    {
        return [
            'tiposEntrega' => $this->consulta->tiposEntrega(),
            'metodos' => $this->consulta->metodosPago(),
            'isv' => (float) config('ferreteria.isv'),
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre']),
        ];
    }
}
