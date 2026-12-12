@extends('layouts.app')

@section('title', 'Venta #'.$venta->id)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Venta <span class="font-mono">#{{ $venta->id }}</span></h1>
            <p class="mt-1 flex items-center gap-2">
                @include('ventas._estado', ['estado' => $venta->estado])
                <span class="font-mono text-sm text-gray-600">{{ $venta->factura ? 'Factura '.$venta->factura->numero() : 'Sin factura' }}</span>
            </p>
        </div>
        <div class="flex gap-2">
            @if ($venta->estaPagada())
                <a href="{{ route('ventas.edit', $venta->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Editar pago</a>
                <form method="POST" action="{{ route('ventas.anular', $venta->id) }}"
                      onsubmit="return confirm('¿Anular la venta #{{ $venta->id }}? Los productos regresarán al inventario.')">
                    @csrf
                    <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Anular</button>
                </form>
            @else
                <form method="POST" action="{{ route('ventas.destroy', $venta->id) }}"
                      onsubmit="return confirm('¿Enviar esta venta anulada a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    @error('venta')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Cliente' => $venta->cliente ? $venta->nombreCliente().' · '.$venta->cliente->documento() : 'Consumidor final',
            'Vendedor' => trim(($venta->empleado?->persona?->nombre ?? '').' '.($venta->empleado?->persona?->apellido ?? '')) ?: '—',
            'Fecha' => $venta->fecha?->format('d/m/Y H:i'),
            'Método de pago' => $venta->metodoPago?->nombre,
            'Cotización' => $venta->cotizacion?->codigo ?? '—',
            'CAI' => $venta->factura?->cai?->codigo ?? '—',
            'Registrada' => $venta->created_at?->format('d/m/Y H:i').' por usuario #'.$venta->created_by,
            'Última edición' => $venta->updated_by ? $venta->updated_at?->format('d/m/Y H:i').' por usuario #'.$venta->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 overflow-x-auto rounded bg-white p-6 shadow">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="mb-2 text-left text-lg font-medium">Productos</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Código</th>
                    <th scope="col" class="px-3 py-2">Producto</th>
                    <th scope="col" class="px-3 py-2 text-right">Cantidad</th>
                    <th scope="col" class="px-3 py-2 text-right">Precio (L)</th>
                    <th scope="col" class="px-3 py-2 text-right">Subtotal (L)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($venta->detalles as $linea)
                    <tr>
                        <td class="px-3 py-2 font-mono">{{ $linea->producto?->codigo }}</td>
                        <td class="px-3 py-2">{{ $linea->producto?->nombre }}</td>
                        <td class="px-3 py-2 text-right">{{ rtrim(rtrim($linea->cantidad, '0'), '.') }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format((float) $linea->precio_unitario, 2) }}</td>
                        <td class="px-3 py-2 text-right">{{ number_format($linea->subtotal(), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="px-3 pt-3 text-right">Subtotal</td><td class="px-3 pt-3 text-right">L {{ number_format((float) $venta->subtotal, 2) }}</td></tr>
                <tr><td colspan="4" class="px-3 text-right">ISV</td><td class="px-3 text-right">L {{ number_format((float) $venta->impuesto, 2) }}</td></tr>
                <tr><td colspan="4" class="px-3 text-right font-medium">Total</td><td class="px-3 text-right text-lg font-semibold">L {{ number_format((float) $venta->total, 2) }}</td></tr>
            </tfoot>
        </table>
    </section>

    <a href="{{ route('ventas.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
