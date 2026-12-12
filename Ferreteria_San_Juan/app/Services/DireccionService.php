<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de direcciones de entrega (SSR y API).
 * DireccionCliente → Cliente exactamente 1; Cliente 1 → Direcciones 0..N.
 */
class DireccionService
{
    public const RELACIONES = ['cliente.persona', 'cliente.empresa'];

    /**
     * @param  array{cliente_id:int,direccion:string,referencia?:string|null,ciudad:string}  $datos
     */
    public function crear(array $datos): DireccionCliente
    {
        return DB::transaction(function () use ($datos) {
            // El cliente no debe ir a la papelera mientras se le agrega la dirección.
            $cliente = Cliente::lockForUpdate()->findOrFail($datos['cliente_id']);
            $direccion = $cliente->direcciones()->create($this->campos($datos));

            return $direccion->load(self::RELACIONES);
        });
    }

    /**
     * Reemplazo completo: la referencia omitida queda vacía.
     *
     * @param  array{direccion:string,referencia?:string|null,ciudad:string}  $datos
     */
    public function actualizar(int $id, array $datos): DireccionCliente
    {
        return DB::transaction(function () use ($id, $datos) {
            $direccion = DireccionCliente::lockForUpdate()->findOrFail($id);
            $direccion->update($this->campos($datos));

            return $direccion->load(self::RELACIONES);
        });
    }

    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $direccion = DireccionCliente::lockForUpdate()->findOrFail($id);
            if ($direccion->pedidos()->abiertos()->exists()) {
                throw ValidationException::withMessages(['direccion' => 'No se puede eliminar: tiene pedidos pendientes de entrega.']);
            }
            if ($direccion->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar la dirección.');
            }
        });
    }

    public function restaurar(int $id): DireccionCliente
    {
        return DB::transaction(function () use ($id) {
            $direccion = DireccionCliente::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if (! Cliente::whereKey($direccion->cliente_id)->exists()) {
                throw ValidationException::withMessages(['direccion' => 'Restaure primero el cliente de esta dirección.']);
            }
            if ($direccion->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar la dirección.');
            }

            return $direccion->load(self::RELACIONES);
        });
    }

    /** @return array<string, string|null> */
    private function campos(array $datos): array
    {
        return [
            'direccion' => $datos['direccion'],
            'referencia' => $datos['referencia'] ?? null,
            'ciudad' => $datos['ciudad'],
        ];
    }
}
