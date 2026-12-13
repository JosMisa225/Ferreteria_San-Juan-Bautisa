<?php

namespace App\Queries;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\Proveedor;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Búsquedas cortas para los buscadores de los formularios (web y API).
 * Cada resultado tiene la misma forma: id, texto, detalle y datos.
 * Solo registros activos y como máximo LIMITE por búsqueda.
 */
class BuscadorQuery
{
    public const LIMITE = 10;

    /** @return Collection<int, array<string, mixed>> */
    public function clientes(string $q): Collection
    {
        $consulta = Cliente::with(['persona', 'empresa']);
        foreach ($this->palabras($q) as $texto) {
            $consulta->where(fn ($c) => $c
                ->whereHas('persona', fn ($p) => $p->where('primer_nombre', 'like', $texto)->orWhere('segundo_nombre', 'like', $texto)->orWhere('primer_apellido', 'like', $texto)->orWhere('segundo_apellido', 'like', $texto)
                    ->orWhere('dni', 'like', $texto)->orWhere('rtn', 'like', $texto))
                ->orWhereHas('empresa', fn ($e) => $e->where('razon_social', 'like', $texto)->orWhere('rtn', 'like', $texto)));
        }

        return $consulta->orderByDesc('id')->limit(self::LIMITE)->get()->map(fn ($c) => $this->cliente($c));
    }

    /** @return Collection<int, array<string, mixed>> */
    public function productos(string $q, ?int $proveedorId = null): Collection
    {
        $consulta = Producto::with('unidadMedida')
            // Con proveedor (compras): solo las categorías que surte.
            ->when($proveedorId, fn ($c) => $c->whereIn('categoria_id', DB::table('categoria_proveedor')
                ->where('proveedor_id', $proveedorId)->select('categoria_id')));
        foreach ($this->palabras($q) as $texto) {
            $consulta->where(fn ($p) => $p->where('codigo', 'like', $texto)->orWhere('nombre', 'like', $texto)
                ->orWhere('modelo', 'like', $texto)->orWhereHas('marca', fn ($m) => $m->where('nombre', 'like', $texto)));
        }

        return $consulta->orderBy('nombre')->limit(self::LIMITE)->get()->map(fn ($p) => $this->producto($p));
    }

    /** Productos por página en el catálogo del punto de venta. */
    public const POR_PAGINA_CATALOGO = 12;

    /**
     * Catálogo del punto de venta: tarjetas con foto, paginadas, filtrables por
     * categoría. Primero los que hay en existencia.
     *
     * @return array{data: Collection<int, array<string, mixed>>, siguiente: int|null}
     */
    public function catalogo(string $q, ?int $categoriaId, int $pagina): array
    {
        $consulta = Producto::with(['unidadMedida', 'categoria'])
            ->when($categoriaId, fn ($c) => $c->where('categoria_id', $categoriaId));
        foreach ($this->palabras($q) as $texto) {
            $consulta->where(fn ($p) => $p->where('codigo', 'like', $texto)->orWhere('nombre', 'like', $texto)
                ->orWhere('modelo', 'like', $texto)->orWhereHas('marca', fn ($m) => $m->where('nombre', 'like', $texto)));
        }
        $paginas = $consulta->orderByRaw('existencia > 0 desc')->orderBy('nombre')->orderBy('id')
            ->paginate(self::POR_PAGINA_CATALOGO, ['*'], 'page', $pagina);

        return [
            'data' => $paginas->getCollection()->map(fn ($p) => $this->producto($p) + [
                'imagen' => $p->urlImagen(api: request()->is('api/*')),
                'categoria' => $p->categoria?->nombre,
                'nombre' => $p->nombre,
                'codigo' => $p->codigo,
            ])->values(),
            'siguiente' => $paginas->hasMorePages() ? $paginas->currentPage() + 1 : null,
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    public function proveedores(string $q): Collection
    {
        $consulta = Proveedor::with(['empresa', 'categorias']);
        foreach ($this->palabras($q) as $texto) {
            $consulta->whereHas('empresa', fn ($e) => $e->where('razon_social', 'like', $texto)->orWhere('rtn', 'like', $texto));
        }

        return $consulta->limit(self::LIMITE)->get()
            ->sortBy('empresa.razon_social', SORT_NATURAL | SORT_FLAG_CASE)->values()->map(fn ($p) => $this->proveedor($p));
    }

    /**
     * Marcas por nombre (sin texto: las primeras en orden alfabético).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function marcas(string $q): Collection
    {
        $consulta = Marca::withCount('productos')->orderBy('nombre');
        foreach ($this->palabras($q) as $texto) {
            $consulta->where('nombre', 'like', $texto);
        }

        return $consulta->limit(self::LIMITE)->get()->map(fn ($m) => $this->marca($m));
    }

    public function marcaPorId(mixed $id): ?array
    {
        $marca = is_numeric($id) ? Marca::withTrashed()->withCount('productos')->find($id) : null;

        return $marca ? $this->marca($marca) : null;
    }

    /** @return array<string, mixed> */
    private function marca(Marca $marca): array
    {
        $productos = $marca->productos_count;

        return [
            'id' => $marca->id,
            'texto' => $marca->nombre,
            'detalle' => $productos === 1 ? '1 producto' : "$productos productos",
            'datos' => [],
        ];
    }

    /**
     * Todas las direcciones activas de un cliente (son pocas).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function direcciones(?int $clienteId): Collection
    {
        if (! $clienteId) {
            return collect();
        }

        return DireccionCliente::where('cliente_id', $clienteId)->orderBy('id')->get()->map(fn ($d) => $this->direccion($d));
    }

    /** Texto del cliente ya elegido, para volver a dibujar el formulario. */
    public function clientePorId(mixed $id): ?array
    {
        $cliente = is_numeric($id) ? Cliente::withTrashed()->with(['persona', 'empresa'])->find($id) : null;

        return $cliente ? $this->cliente($cliente) : null;
    }

    public function proveedorPorId(mixed $id): ?array
    {
        $proveedor = is_numeric($id) ? Proveedor::withTrashed()->with(['empresa', 'categorias'])->find($id) : null;

        return $proveedor ? $this->proveedor($proveedor) : null;
    }

    /**
     * Productos ya elegidos en las líneas, por id. $precios reemplaza el precio
     * de venta (p. ej. el pactado en un pedido).
     *
     * @param  iterable<array<string, mixed>>  $lineas
     * @return Collection<int, array<string, mixed>>
     */
    public function productosDeLineas(iterable $lineas, ?Collection $precios = null): Collection
    {
        $ids = collect($lineas)->pluck('producto_id')->filter(fn ($id) => is_numeric($id))->unique();
        if ($ids->isEmpty()) {
            return collect();
        }

        return Producto::withTrashed()->with('unidadMedida')->whereKey($ids)->get()
            ->mapWithKeys(fn ($p) => [$p->id => $this->producto($p, $precios[$p->id] ?? null)]);
    }

    /** @return array<string, mixed> */
    public function cliente(Cliente $cliente): array
    {
        return ['id' => $cliente->id, 'texto' => $cliente->nombreMostrar(), 'detalle' => $cliente->documento(), 'datos' => (object) []];
    }

    /** @return array<string, mixed> */
    public function producto(Producto $producto, mixed $precio = null): array
    {
        $unidad = $producto->unidadMedida?->abreviatura;
        $precio = number_format((float) ($precio ?? $producto->precio_venta), 2, '.', '');

        return [
            'id' => $producto->id,
            'texto' => "{$producto->codigo} · {$producto->nombre}",
            'detalle' => 'L '.number_format((float) $precio, 2).' · hay '.(float) $producto->existencia.' '.$unidad,
            'datos' => ['precio' => $precio, 'existencia' => (string) (float) $producto->existencia, 'unidad' => $unidad],
        ];
    }

    /** @return array<string, mixed> */
    public function proveedor(Proveedor $proveedor): array
    {
        $surte = $proveedor->categorias->pluck('nombre')->join(', ');

        return ['id' => $proveedor->id, 'texto' => $proveedor->empresa?->razon_social,
            'detalle' => $proveedor->empresa?->rtn.($surte ? ' · Surte: '.$surte : ''), 'datos' => (object) []];
    }

    /** @return array<string, mixed> */
    public function direccion(DireccionCliente $direccion): array
    {
        return ['id' => $direccion->id, 'texto' => $direccion->textoCompleto(), 'detalle' => null, 'datos' => (object) []];
    }

    /** @return list<string> cada palabra como patrón LIKE */
    private function palabras(string $q): array
    {
        $palabras = preg_split('/\s+/', trim($q), -1, PREG_SPLIT_NO_EMPTY);

        return array_map(fn ($p) => '%'.addcslashes($p, '%_\\').'%', array_slice($palabras, 0, 5));
    }
}
