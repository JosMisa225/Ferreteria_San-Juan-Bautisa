<?php

namespace App\Http\Requests\Ruta;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Consultar qué vehículos y empleados están libres en una fecha.
 * ruta_id: la ruta que se edita (no se cuenta como ocupación).
 */
class DisponibilidadRutaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'ruta_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function fecha(): string
    {
        return $this->validated('fecha') ?? today()->toDateString();
    }

    public function rutaId(): ?int
    {
        $id = $this->validated('ruta_id');

        return $id === null ? null : (int) $id;
    }
}
