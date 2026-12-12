@extends('layouts.app')

@section('title', $cotizacion->codigo)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Cotización <span class="font-mono">{{ $cotizacion->codigo }}</span></h1>
            <p class="mt-1">@include('cotizaciones._estado', ['estado' => $cotizacion->estado])</p>
        </div>
        <div class="flex gap-2">
            @if ($cotizacion->esPendiente())
                <a href="{{ route('cotizaciones.edit', $cotizacion->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            @endif
            @if ($cotizacion->estado?->nombre !== 'Convertida')
                <form method="POST" action="{{ route('cotizaciones.destroy', $cotizacion->id) }}"
                      onsubmit="return confirm('¿Enviar esta cotización a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    @error('cotizacion')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Cliente' => $cotizacion->cliente ? $cotizacion->cliente->nombreMostrar().' · '.$cotizacion->cliente->documento() : '—',
            'Elaborada por' => trim(($cotizacion->empleado?->persona?->nombre ?? '').' '.($cotizacion->empleado?->persona?->apellido ?? '')) ?: '—',
            'Fecha' => $cotizacion->fecha?->format('d/m/Y'),
            'Vence' => $cotizacion->fecha_vencimiento?->format('d/m/Y'),
            'Registrada' => $cotizacion->created_at?->format('d/m/Y H:i').' por usuario #'.$cotizacion->created_by,
            'Última edición' => $cotizacion->updated_by ? $cotizacion->updated_at?->format('d/m/Y H:i').' por usuario #'.$cotizacion->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
        @if ($cotizacion->observacion)
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-sm text-gray-500">Observación</dt>
                <dd class="whitespace-pre-line">{{ $cotizacion->observacion }}</dd>
            </div>
        @endif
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
                @foreach ($cotizacion->detalles as $linea)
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
                <tr>
                    <td colspan="4" class="px-3 pt-3 text-right font-medium">Total</td>
                    <td class="px-3 pt-3 text-right text-lg font-semibold">L {{ number_format($cotizacion->calcularTotal(), 2) }}</td>
                </tr>
            </tfoot>
        </table>
    </section>

    @if ($cotizacion->venta)
        <p class="mt-6 rounded bg-blue-50 px-4 py-3 text-blue-900">
            Convertida en la <a href="{{ route('ventas.show', $cotizacion->venta->id) }}" class="font-medium underline">venta #{{ $cotizacion->venta->id }}</a>.
        </p>
    @elseif ($cotizacion->sePuedeConvertir() && ! $cotizacion->trashed())
        <form method="POST" action="{{ route('ventas.store') }}" class="mt-6 flex flex-wrap items-end gap-3 rounded bg-white p-6 shadow"
              onsubmit="return confirm('¿Convertir {{ $cotizacion->codigo }} en venta? Se descontará el inventario.')">
            @csrf
            <input type="hidden" name="cotizacion_id" value="{{ $cotizacion->id }}">
            <div>
                <label for="metodo_pago_id" class="mb-1 block text-sm font-medium">Método de pago</label>
                <select id="metodo_pago_id" name="metodo_pago_id" required class="rounded border border-gray-300 px-3 py-2">
                    @foreach ($metodos as $metodo)
                        <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id') == $metodo->id)>{{ $metodo->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded bg-green-600 px-4 py-2 text-white hover:bg-green-700">Convertir en venta</button>
            <p class="w-full text-xs text-gray-500">Se venden las mismas líneas al precio cotizado, más ISV.</p>
            @error('cotizacion_id')<p class="w-full text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
            @error('metodo_pago_id')<p class="w-full text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        </form>
    @endif

    <a href="{{ route('cotizaciones.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
