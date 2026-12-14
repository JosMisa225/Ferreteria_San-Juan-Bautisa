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
    private const CAMPOS_PERSONA = ['dni', 'rtn', 'primer_nombre', 'segundo_nombre', 'primer_apellido', 'segundo_apellido', 'fecha_nacimiento', 'sexo', 'correo'];

    private const CAMPOS_EMPRESA = ['razon_social', 'rtn', 'correo', 'direccion'];

    public const RELACIONES = ['persona.telefonos', 'empresa.telefonos', 'direcciones'];

    public function __construct(private TelefonoService $telefonos) {}

    /**
     * Si el DNI o el RTN ya es de una persona o empresa registrada (empleado,
     * contacto, proveedor), se reutiliza solo con confirmación y sin cambiar
     * sus datos; solo se le agregan los teléfonos nuevos.
     *
     * @param  array<string, mixed>  $datos  datos validados (incluye "tipo")
     */
    public function crear(array $datos): Cliente
    {
        return DB::transaction(function () use ($datos) {
            $natural = $datos['tipo'] === Cliente::NATURAL;
            $campo = $natural ? 'dni' : 'rtn';
            $dueno = ($natural ? Persona::withTrashed() : Empresa::withTrashed())
                ->where($campo, $datos[$campo])->lockForUpdate()->first();

            if ($dueno) {
                $this->exigirReutilizable($dueno, $campo, $datos);
                if (! $this->telefonos->agregar($dueno, $datos['telefonos'] ?? [])) {
                    throw ValidationException::withMessages(['telefonos' => 'Escriba al menos un número de teléfono.']);
                }
            } else {
                $dueno = $natural
                    ? Persona::create(Arr::only($datos, self::CAMPOS_PERSONA))
                    : Empresa::create(Arr::only($datos, self::CAMPOS_EMPRESA));
                $this->telefonos->sincronizar($dueno, $datos['telefonos'] ?? []);
            }
            $cliente = Cliente::create([$natural ? 'persona_id' : 'empresa_id' => $dueno->id]);

            return $cliente->load(self::RELACIONES);
        });
    }

    /**
     * Hace cliente a una persona (empleado) o empresa (proveedor) ya registrada,
     * con sus datos y teléfonos tal como están. Si ya fue cliente y está en la
     * papelera, se restaura; si ya es cliente, se devuelve el mismo.
     *
     * @return array{0: Cliente, 1: 'nuevo'|'restaurado'|'existente'}
     */
    public function registrarExistente(Persona|Empresa $dueno): array
    {
        return DB::transaction(function () use ($dueno) {
            $columna = $dueno instanceof Persona ? 'persona_id' : 'empresa_id';
            $dueno = $dueno::lockForUpdate()->findOrFail($dueno->id); // activa: si está en la papelera, 404

            $cliente = Cliente::withTrashed()->where($columna, $dueno->id)->lockForUpdate()->first();
            if ($cliente && ! $cliente->trashed()) {
                return [$cliente, 'existente'];
            }
            if ($cliente) {
                if ($cliente->restore() === false) {
                    throw new \RuntimeException('No se pudo restaurar el cliente.');
                }

                return [$cliente, 'restaurado'];
            }

            return [Cliente::create([$columna => $dueno->id]), 'nuevo'];
        });
    }

    /** La persona o empresa registrada solo se usa si está activa, aún no es cliente y se confirmó. */
    private function exigirReutilizable(Persona|Empresa $dueno, string $campo, array $datos): void
    {
        $documento = $campo === 'dni' ? 'DNI' : 'RTN';
        $nombre = $dueno instanceof Persona ? $dueno->nombreCompleto() : "«{$dueno->razon_social}»";

        if ($dueno->trashed()) {
            throw ValidationException::withMessages([$campo => "El $documento está en la papelera."]);
        }
        $columna = $dueno instanceof Persona ? 'persona_id' : 'empresa_id';
        if (Cliente::withTrashed()->where($columna, $dueno->id)->exists()) {
            throw ValidationException::withMessages([$campo => "El $documento ya está registrado."]);
        }
        if (($datos["confirmar_$campo"] ?? null) !== $datos[$campo]) {
            // Aviso claro de en qué parte del sistema ya existe.
            $rol = match (true) {
                $dueno instanceof Empresa && $dueno->proveedor()->exists() => ', registrada como PROVEEDOR',
                $dueno instanceof Persona && $dueno->empleado()->exists() => ', registrada como EMPLEADO',
                default => '',
            };
            throw ValidationException::withMessages([
                $campo => "Este $documento ya es de {$nombre}{$rol}.",
                "confirmar_$campo" => "Confirme si $nombre es el cliente que está registrando. Se usarán sus datos registrados, sin cambiarlos.",
            ]);
        }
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
     * puede ser también empleado o proveedor.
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
