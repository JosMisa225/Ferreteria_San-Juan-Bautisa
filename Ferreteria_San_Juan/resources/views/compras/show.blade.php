@extends('layouts.app')

@section('title', 'Compra #'.$compra->id)

@section('content')
    @error('compra')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Compra #{{ $compra->id }}</h1>
            <p class="mt-1 text-sm text-gray-600">
                Factura del proveedor <span class="font-mono">{{ $compra->numero_factura_proveedor }}</span>
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('compras.edit', $compra->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            <form method="POST" action="{{ route('compras.destroy', $compra->id) }}"
                  onsubmit="return confirm('¿Enviar esta compra a la papelera? Su mercadería se restará del inventario.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <dt class="text-sm text-gray-500">Proveedor</dt>
            <dd class="font-medium">
                @if ($compra->proveedor)
                    <a href="{{ route('proveedores.show', $compra->proveedor->id) }}" class="text-blue-700 hover:underline">{{ $compra->proveedor->empresa?->razon_social }}</a>
                    @if ($compra->proveedor->trashed()) <span class="text-xs text-gray-500">(en la papelera)</span> @endif
                @endif
            </dd>
        </div>
        @foreach ([
            'Fecha de recepción' => $compra->fecha?->format('d/m/Y H:i'),
            'Recibió' => $compra->empleado?->persona?->nombreCompleto() ?? '—',
            'Observación' => $compra->observacion ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <h2 class="mb-3 text-lg font-medium">Productos recibidos</h2>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <caption class="sr-only">Líneas de la compra</caption>
                <thead class="bg-gray-50 text-left">
                    <tr>
                        <th scope="col" class="px-3 py-2">Producto</th>
                        <th scope="col" class="px-3 py-2 text-right">Cantidad</th>
                        <th scope="col" class="px-3 py-2 text-right">Costo unitario (L)</th>
                        <th scope="col" class="px-3 py-2 text-right">Subtotal (L)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($compra->detalles as $linea)
                        <tr>
                            <td class="px-3 py-2">{{ $linea->producto?->codigo }} · {{ $linea->producto?->nombre }}</td>
                            <td class="px-3 py-2 text-right">{{ (float) $linea->cantidad }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $linea->costo_unitario, 2) }}</td>
                            <td class="px-3 py-2 text-right font-mono">{{ number_format($linea->subtotal(), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="px-3 pt-3 text-right font-medium">Total</td>
                        <td class="px-3 pt-3 text-right font-mono text-lg font-semibold">L {{ number_format($compra->calcularTotal(), 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <p class="mt-3 text-xs text-gray-500">
            Registrada el {{ $compra->created_at?->format('d/m/Y H:i') }} por usuario #{{ $compra->created_by }}@if ($compra->updated_by); última edición por usuario #{{ $compra->updated_by }}@endif.
        </p>
    </section>

    <a href="{{ route('compras.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
