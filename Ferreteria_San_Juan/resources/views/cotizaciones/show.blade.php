@extends('layouts.app')

@section('title', $cotizacion->codigo)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Cotización <span class="font-mono">{{ $cotizacion->codigo }}</span></h1>
            <p class="mt-1">@include('cotizaciones._estado', ['estado' => $cotizacion->estado])</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('usar', 'cotizaciones.imprimir')
                <a href="{{ route('cotizaciones.imprimir', $cotizacion->id) }}" class="btn btn-secundario"><x-icono nombre="documento" /> Imprimir</a>
            @endcan
            @if ($cotizacion->esPendiente())
                <a href="{{ route('cotizaciones.edit', $cotizacion->id) }}" class="btn btn-primario">Editar</a>
            @endif
            @if ($cotizacion->estado?->nombre !== 'Convertida')
                <form method="POST" action="{{ route('cotizaciones.destroy', $cotizacion->id) }}"
                      onsubmit="return confirm('¿Enviar esta cotización a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endif
        </div>
    </div>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Cliente' => $cotizacion->cliente ? $cotizacion->cliente->nombreMostrar().' · '.$cotizacion->cliente->documento() : '—',
            'Elaborada por' => trim(($cotizacion->empleado?->persona?->nombre ?? '').' '.($cotizacion->empleado?->persona?->apellido ?? '')) ?: '—',
            'Fecha' => $cotizacion->fecha?->format('d/m/Y'),
            'Vence' => $cotizacion->fecha_vencimiento?->format('d/m/Y'),
            'Registrada' => $cotizacion->created_at?->format('d/m/Y H:i').' por usuario #'.$cotizacion->created_by,
            'Última edición' => $cotizacion->updated_by ? $cotizacion->updated_at?->format('d/m/Y H:i').' por usuario #'.$cotizacion->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
        @if ($cotizacion->observacion)
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-sm text-tinta-suave">Observación</dt>
                <dd class="whitespace-pre-line">{{ $cotizacion->observacion }}</dd>
            </div>
        @endif
    </dl>

    <section class="mt-6 overflow-x-auto tarjeta">
        <table class="tabla">
            <caption class="mb-2 text-left text-lg font-medium">Productos</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Producto</th>
                    <th scope="col" class="text-right">Cantidad</th>
                    <th scope="col" class="text-right">Precio (L)</th>
                    <th scope="col" class="text-right">Subtotal (L)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cotizacion->detalles as $linea)
                    <tr>
                        <td class="font-mono">{{ $linea->producto?->codigo }}</td>
                        <td>{{ $linea->producto?->nombre }}</td>
                        <td class="text-right">{{ rtrim(rtrim($linea->cantidad, '0'), '.') }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                        <td class="text-right">{{ number_format((float) $linea->precio_unitario, 2) }}</td>
                        <td class="text-right">{{ number_format($linea->subtotal(), 2) }}</td>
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
        <p class="mt-6 rounded-md border border-linea bg-slate-50 px-4 py-3">
            Convertida en la <a href="{{ route('ventas.show', $cotizacion->venta->id) }}" class="font-medium underline">venta #{{ $cotizacion->venta->id }}</a>.
        </p>
    @elseif ($cotizacion->sePuedeConvertir() && ! $cotizacion->trashed())
        @can('usar', 'ventas.store')
            <form method="POST" action="{{ route('ventas.store') }}" class="mt-6 flex flex-wrap items-end gap-3 tarjeta"
                  onsubmit="return confirm('¿Convertir {{ $cotizacion->codigo }} en venta? Se descontará el inventario.')">
                @csrf
                <input type="hidden" name="cotizacion_id" value="{{ $cotizacion->id }}">
                <div>
                    <label for="metodo_pago_id" class="etiqueta">Método de pago</label>
                    <select id="metodo_pago_id" name="metodo_pago_id" required class="campo w-auto">
                        @foreach ($metodos as $metodo)
                            <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id') == $metodo->id)>{{ $metodo->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primario">Convertir en venta</button>
                <p class="w-full text-sm text-tinta-suave">Se venden las mismas líneas al precio cotizado, más ISV.</p>
                @error('cotizacion_id')<p class="w-full text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                @error('metodo_pago_id')<p class="w-full text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
            </form>
        @endcan
    @endif

    <a href="{{ route('cotizaciones.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
