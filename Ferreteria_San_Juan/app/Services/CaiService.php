<?php

namespace App\Services;

use App\Models\Cai;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Escrituras de CAI (SSR y API), cada una en una transacción.
 *
 * Reglas:
 *  - Solo un CAI activo: al activar uno, los demás se desactivan (uno por uno, auditado).
 *  - Dos CAI del mismo establecimiento, punto y tipo no pueden cruzar sus rangos,
 *    porque generarían el mismo número de factura.
 *  - Con facturas emitidas, los datos fiscales y el inicio del rango no cambian,
 *    y el rango final no puede quedar por debajo del último correlativo usado.
 */
class CaiService
{
    private const FIJOS_CON_FACTURAS = ['codigo', 'establecimiento', 'punto_emision', 'tipo_documento', 'rango_inicial'];

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function crear(array $datos): Cai
    {
        return DB::transaction(function () use ($datos) {
            $this->bloquearTodos();
            $this->exigirRangoLibre($datos);

            if (! empty($datos['activo'])) {
                $this->exigirActivable($datos['fecha_limite_emision']);
                $this->desactivarOtros(null);
            }

            return Cai::create(Arr::only($datos, (new Cai)->getFillable()))->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $datos  datos validados
     */
    public function actualizar(int $id, array $datos): Cai
    {
        return DB::transaction(function () use ($id, $datos) {
            $this->bloquearTodos();
            $cai = Cai::findOrFail($id);

            if ($cai->tieneFacturas()) {
                $errores = [];
                foreach (self::FIJOS_CON_FACTURAS as $campo) {
                    if ((string) $datos[$campo] !== (string) $cai->$campo) {
                        $errores[$campo] = 'No se puede cambiar: este CAI ya tiene facturas emitidas.';
                    }
                }
                if ((int) $datos['rango_final'] < $cai->ultimoCorrelativo()) {
                    $errores['rango_final'] = "No puede ser menor que el último correlativo usado ({$cai->ultimoCorrelativo()}).";
                }
                if ($errores) {
                    throw ValidationException::withMessages($errores);
                }
            }

            $this->exigirRangoLibre($datos, $cai->id);

            if (! empty($datos['activo'])) {
                $this->exigirActivable($datos['fecha_limite_emision']);
                $this->desactivarOtros($cai->id);
            }

            $cai->update(Arr::only($datos, $cai->getFillable()));

            return $cai->refresh();
        });
    }

    /** Activa este CAI y desactiva el que estuviera activo. */
    public function activar(int $id): Cai
    {
        return DB::transaction(function () use ($id) {
            $this->bloquearTodos();
            $cai = Cai::findOrFail($id);
            $this->exigirActivable($cai->fecha_limite_emision->toDateString());
            if ($cai->disponibles() === 0) {
                throw ValidationException::withMessages(['cai' => 'Este CAI ya no tiene correlativos disponibles.']);
            }

            $this->desactivarOtros($cai->id);
            $cai->update(['activo' => true]);

            return $cai->refresh();
        });
    }

    /** Solo un CAI sin facturas: los usados son parte del historial fiscal. */
    public function eliminar(int $id): void
    {
        DB::transaction(function () use ($id) {
            $cai = Cai::lockForUpdate()->findOrFail($id);
            if ($cai->tieneFacturas()) {
                throw ValidationException::withMessages([
                    'cai' => 'No se puede eliminar un CAI con facturas emitidas; desactívelo.',
                ]);
            }
            // Un CAI en la papelera nunca queda activo.
            $cai->update(['activo' => false]);
            if ($cai->delete() === false) {
                throw new \RuntimeException('No se pudo eliminar el CAI.');
            }
        });
    }

    /** Vuelve como inactivo: para usarlo hay que activarlo a propósito. */
    public function restaurar(int $id): Cai
    {
        return DB::transaction(function () use ($id) {
            $cai = Cai::onlyTrashed()->lockForUpdate()->findOrFail($id);
            if ($cai->restore() === false) {
                throw new \RuntimeException('No se pudo restaurar el CAI.');
            }

            return $cai->refresh();
        });
    }

    /**
     * Bloquea la tabla completa (son pocas filas) para que dos usuarios no
     * activen CAI distintos ni registren rangos cruzados al mismo tiempo.
     */
    private function bloquearTodos(): void
    {
        Cai::withTrashed()->lockForUpdate()->pluck('id');
    }

    private function desactivarOtros(?int $exceptoId): void
    {
        Cai::where('activo', true)
            ->when($exceptoId, fn ($q) => $q->whereKeyNot($exceptoId))
            ->get()
            ->each(fn (Cai $otro) => $otro->update(['activo' => false]));
    }

    private function exigirActivable(string $fechaLimite): void
    {
        if ($fechaLimite < now()->toDateString()) {
            throw ValidationException::withMessages([
                'activo' => 'No se puede activar un CAI con la fecha límite vencida.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function exigirRangoLibre(array $datos, ?int $exceptoId = null): void
    {
        $cruce = Cai::withTrashed()
            ->where('establecimiento', $datos['establecimiento'])
            ->where('punto_emision', $datos['punto_emision'])
            ->where('tipo_documento', $datos['tipo_documento'])
            ->where('rango_inicial', '<=', $datos['rango_final'])
            ->where('rango_final', '>=', $datos['rango_inicial'])
            ->when($exceptoId, fn ($q) => $q->whereKeyNot($exceptoId))
            ->first();

        if ($cruce) {
            throw ValidationException::withMessages([
                'rango_inicial' => "El rango se cruza con el CAI {$cruce->codigo} ({$cruce->rango_inicial}–{$cruce->rango_final}) del mismo punto de emisión.",
            ]);
        }
    }
}
