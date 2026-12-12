<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Persona;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de clientes (SSR y API). Cada cliente se guarda junto con su
 * Persona o Empresa en una sola transacción; ModelBase completa la auditoría.
 */
class ClienteService
{
    private const CAMPOS_PERSONA = ['dni', 'rtn', 'nombre', 'apellido', 'sexo', 'correo'];

    private const CAMPOS_EMPRESA = ['razon_social', 'rtn', 'correo', 'direccion'];

    public const RELACIONES = ['persona.telefonos', 'empresa.telefonos', 'direcciones'];

    public function __construct(private TelefonoService $telefonos) {}

    /**
     * @param  array<string, mixed>  $datos  datos validados (incluye "tipo")
     */
    public function crear(array $datos): Cliente
    {
        return DB::transaction(function () use ($datos) {
            if ($datos['tipo'] === Cliente::NATURAL) {
                $dueno = Persona::create(Arr::only($datos, self::CAMPOS_PERSONA));
                $cliente = Cliente::create(['persona_id' => $dueno->id]);
            } else {
                $dueno = Empresa::create(Arr::only($datos, self::CAMPOS_EMPRESA));
                $cliente = Cliente::create(['empresa_id' => $dueno->id]);
            }
            $this->telefonos->sincronizar($dueno, $datos['telefonos'] ?? []);

            return $cliente->load(self::RELACIONES);
        });
    }

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function actualizar(int $id, array $datos): Cliente
    {
        return DB::transaction(function () use ($id, $datos) {
            $cliente = Cliente::lockForUpdate()->findOrFail($id);

            if ($cliente->tipo() === Cliente::NATURAL) {
                $dueno = Persona::lockForUpdate()->findOrFail($cliente->persona_id);
                $dueno->fill($this->conNulos($datos, self::CAMPOS_PERSONA))->save();
            } else {
                $dueno = Empresa::lockForUpdate()->findOrFail($cliente->empresa_id);
                $dueno->fill($this->conNulos($datos, self::CAMPOS_EMPRESA))->save();
            }
            // Reemplazo completo: sin "telefonos" en el PUT, quedan sin teléfonos.
            $this->telefonos->sincronizar($dueno, $datos['telefonos'] ?? []);

            // El cliente también registra quién lo editó por última vez, aunque
            // sus columnas no cambien. Si ya tenía ese editor y esa hora, no hay
            // nada que guardar; si no, save() dispara updating en ModelBase.
            $cliente->updated_by = Auth::id();
            $cliente->updated_at = $cliente->freshTimestamp();
            $cliente->save();

            return $cliente->load(self::RELACIONES);
        });
    }

    /**
     * Borrado suave del cliente. Su persona o empresa se conserva:
     * puede ser también empleado, contacto o proveedor.
     */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $cliente = Cliente::lockForUpdate()->findOrFail($id);
            if ($cliente->pedidos()->abiertos()->exists()) {
                throw ValidationException::withMessages(['cliente' => 'No se puede eliminar: tiene pedidos pendientes de entrega.']);
            }
            if ($cliente->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el cliente.');
            }
        });
    }

    public function restaurar(int $id): Cliente
    {
        return DB::transaction(function () use ($id) {
            $cliente = Cliente::onlyTrashed()->lockForUpdate()->findOrFail($id);

            $padreActivo = $cliente->tipo() === Cliente::NATURAL
                ? $cliente->persona()->exists()
                : $cliente->empresa()->exists();
            if (! $padreActivo) {
                throw ValidationException::withMessages([
                    'cliente' => 'No se puede restaurar: su '.($cliente->tipo() === Cliente::NATURAL ? 'persona' : 'empresa').' está eliminada.',
                ]);
            }

            if ($cliente->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el cliente.');
            }

            return $cliente->load(self::RELACIONES);
        });
    }

    /**
     * PUT es reemplazo completo: un campo opcional omitido queda en null.
     *
     * @param  array<string, mixed>  $datos
     * @param  list<string>  $campos
     * @return array<string, mixed>
     */
    private function conNulos(array $datos, array $campos): array
    {
        return array_merge(array_fill_keys($campos, null), Arr::only($datos, $campos));
    }
}
