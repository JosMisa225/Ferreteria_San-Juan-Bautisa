<?php

namespace App\Http\Requests\Pedido;

use App\Models\Pedido;
use App\Models\TipoEntrega;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Registrar un pedido (web y API). Dos formas:
 *  - encargo por WhatsApp o llamada: se paga al recibir (método de pago y,
 *    en efectivo, con cuánto pagará para llevar cambio);
 *  - de una venta: con venta_id, lleva a domicilio todo o parte de una venta
 *    ya pagada (si el cliente se lo lleva, no hace falta pedido).
 * El código, la fecha, el empleado, el estado y los precios los pone el servidor.
 */
class StorePedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** ¿El pedido entrega una venta de mostrador? */
    protected function esDeMostrador(): bool
    {
        return $this->filled('venta_id');
    }

    /** Descarta las filas de reserva del formulario web; conserva los índices para que cada error salga en su fila. */
    protected function prepareForValidation(): void
    {
        if ($this->expectsJson() || ! is_array($this->input('detalles'))) {
            return;
        }
        $mostrador = $this->esDeMostrador();
        $this->merge(['detalles' => array_filter(
            $this->input('detalles'),
            fn ($fila) => ! is_array($fila) || ($mostrador
                // Cada producto de la venta trae su fila: vacío o 0 significa «no va en esta entrega».
                ? filled($fila['cantidad'] ?? null) && $fila['cantidad'] != 0
                : filled($fila['producto_id'] ?? null) || filled($fila['cantidad'] ?? null)),
        )]);
    }

    /** @return list<string> */
    protected function reglaFechaFutura(): array
    {
        return ['after_or_equal:'.now()->format('Y-m-d\TH:i')];
    }

    protected function activo(string $tabla): Exists
    {
        return Rule::exists($tabla, 'id')->whereNull('deleted_at');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $mostrador = $this->esDeMostrador();
        $domicilio = TipoEntrega::where('nombre', Pedido::DOMICILIO)->value('id');
        $aDomicilio = $domicilio !== null && $this->input('tipo_entrega_id') == $domicilio;

        return [
            'venta_id' => ['nullable', 'integer', $this->activo('ventas')],
            // De mostrador, el cliente es el de la venta; solo hace falta si fue a consumidor final.
            'cliente_id' => [$mostrador ? 'nullable' : 'required', 'integer', $this->activo('clientes')],
            'metodo_pago_id' => $mostrador ? ['exclude'] : ['required', 'integer', $this->activo('metodos_pago')],
            'paga_con' => $mostrador ? ['exclude'] : ['nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            // La entrega de una venta siempre es a domicilio.
            'tipo_entrega_id' => ['required', 'integer', $this->activo('tipos_entrega'), ...($mostrador ? [Rule::in([$domicilio])] : [])],
            // En tienda no hay dirección ni envío: si llegan, se ignoran.
            'direccion_cliente_id' => $aDomicilio ? ['required', 'integer', $this->activo('direcciones_cliente')] : ['exclude'],
            'costo_envio' => $aDomicilio ? ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'] : ['exclude'],
            'fecha_entrega_estimada' => ['required', 'date_format:Y-m-d\TH:i', ...$this->reglaFechaFutura()],
            'observacion' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1', 'max:100'],
            'detalles.*' => ['array'],
            'detalles.*.producto_id' => ['required', 'integer', 'distinct', $mostrador ? Rule::exists('productos', 'id') : $this->activo('productos')],
            'detalles.*.cantidad' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'venta_id' => 'venta',
            'cliente_id' => 'cliente',
            'metodo_pago_id' => 'método de pago',
            'paga_con' => 'paga con',
            'tipo_entrega_id' => 'tipo de entrega',
            'direccion_cliente_id' => 'dirección de entrega',
            'costo_envio' => 'costo de envío',
            'fecha_entrega_estimada' => 'entrega estimada',
            'observacion' => 'observación',
            'detalles' => 'líneas',
            'detalles.*.producto_id' => 'producto',
            'detalles.*.cantidad' => 'cantidad',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'direccion_cliente_id.required' => 'Elija la dirección donde se entregará.',
            'tipo_entrega_id.in' => 'La entrega de una venta es a domicilio: si el cliente se lo lleva, no hace falta pedido.',
            'fecha_entrega_estimada.after_or_equal' => 'La entrega estimada no puede estar en el pasado.',
            'detalles.required' => 'Agregue al menos una línea con producto y cantidad.',
            'detalles.min' => 'Agregue al menos una línea con producto y cantidad.',
            'detalles.*.producto_id.distinct' => 'El producto está repetido; sume la cantidad en una sola línea.',
        ];
    }
}
