<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

abstract class ModelBase extends Model
{
    use SoftDeletes;

    protected static function actorId(): int
    {
        $id = Auth::id();
        if ($id === null) {
            throw new \LogicException('Se requiere un actor autenticado para auditar.');
        }

        return (int) $id;
    }

    /**
     * Para documentos con líneas (cotización, pedido): si solo cambiaron las
     * líneas, el encabezado no queda «sucio» y Eloquent no lo guardaría. Esto
     * lo marca como editado por el usuario actual, sin tocar otros campos.
     */
    public function marcarEditado(): void
    {
        $this->updated_by = static::actorId();
        $this->updated_at = $this->freshTimestamp();
    }

    /** «13/12/2026 08:30 por Ana López (ana)»: quién registró el dato y cuándo. */
    public function registradoPor(): string
    {
        return $this->created_at?->format('d/m/Y H:i').' por '.User::etiqueta($this->created_by);
    }

    /** Igual para la última edición; null si nunca se editó. */
    public function editadoPor(): ?string
    {
        if ($this->updated_by === null) {
            return null;
        }

        return $this->updated_at?->format('d/m/Y H:i').' por '.User::etiqueta($this->updated_by);
    }

    protected static function booted(): void
    {
        static::creating(function ($model) {
            $model->created_by = static::actorId();
            $model->updated_by = null;
            $model->deleted_by = null;
            $model->deleted_at = null;
        });

        static::updating(function ($model) {
            $model->updated_by = static::actorId();
        });

        static::deleting(function ($model) {
            if ($model->isForceDeleting()) {
                throw new \LogicException('Solo se permite borrado suave.');
            }
            $model->deleted_by = static::actorId();
            $model->saveQuietly();
        });

        static::restoring(function ($model) {
            static::actorId();
            $model->deleted_by = null;
        });
    }
}
