<?php

namespace Tests\Feature\Productos;

use App\Models\Categoria;
use App\Models\EstadoProducto;
use App\Models\Marca;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Catálogos y productos de prueba, registrados por un actor explícito.
 */
trait ConCatalogosDeProducto
{
    protected Categoria $herramientas;

    protected Categoria $fontaneria;

    protected Marca $truper;

    protected UnidadMedida $unidad;

    protected EstadoProducto $activo;

    protected EstadoProducto $descontinuado;

    protected function crearCatalogos(User $actor): void
    {
        $this->comoActor($actor, function () {
            $this->herramientas = Categoria::create(['nombre' => 'Herramientas']);
            $this->fontaneria = Categoria::create(['nombre' => 'Fontanería']);
            $this->truper = Marca::create(['nombre' => 'Truper']);
            $this->unidad = UnidadMedida::create(['nombre' => 'Unidad', 'abreviatura' => 'und']);
            $this->activo = EstadoProducto::create(['nombre' => 'Activo']);
            $this->descontinuado = EstadoProducto::create(['nombre' => 'Descontinuado']);
        });
    }

    /** @return array<string, mixed> */
    protected function datosProducto(array $cambios = []): array
    {
        return array_merge([
            'nombre' => 'Martillo de uña',
            'descripcion' => 'Mango de fibra',
            'categoria_id' => $this->herramientas->id,
            'marca_id' => $this->truper->id,
            'modelo' => 'MU-16',
            'medida' => '16 oz',
            'unidad_medida_id' => $this->unidad->id,
            'estado_producto_id' => $this->activo->id,
            'precio_venta' => '185.50',
            'existencia_minima' => '5',
        ], $cambios);
    }

    protected function crearProducto(User $actor, array $cambios = []): Producto
    {
        return $this->comoActor($actor, fn () => Producto::create($this->datosProducto($cambios) + ['codigo' => 'HE-'.str_pad((string) (Producto::withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT)]));
    }

    protected function comoActor(User $actor, callable $accion): mixed
    {
        try {
            Auth::setUser($actor);

            return $accion();
        } finally {
            Auth::forgetGuards();
        }
    }
}
