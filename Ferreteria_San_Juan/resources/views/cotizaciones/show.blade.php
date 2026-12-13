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
            @can('usar', 'cotizaciones.pdf')
                <a href="{{ route('cotizaciones.pdf', $cotizacion->id) }}" class="btn btn-secundario"><x-icono nombre="documento" /> Descargar PDF</a>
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
            'Registrada' => $cotizacion->registradoPor(),
            'Última edición' => $cotizacion->editadoPor() ?? '—',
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
                @php
                    $subtotalCotizado = $cotizacion->calcularTotal();
                @endphp
                <tr>
                    <td colspan="4" class="px-3 pt-3 text-right">Subtotal</td>
                    <td class="px-3 pt-3 text-right">L {{ number_format($subtotalCotizado, 2) }}</td>
                </tr>
                <tr>
                    <td colspan="4" class="px-3 text-right">ISV ({{ (float) config('ferreteria.isv') * 100 }} %)</td>
                    <td class="px-3 text-right">L {{ number_format(\App\Models\Cotizacion::impuestoDe($subtotalCotizado), 2) }}</td>
                </tr>
                <tr>
                    <td colspan="4" class="px-3 text-right font-medium">Total</td>
                    <td class="px-3 text-right text-lg font-semibold">L {{ number_format(\App\Models\Cotizacion::conIsv($subtotalCotizado), 2) }}</td>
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
            @php
                $totalConIsv = \App\Models\Cotizacion::conIsv($cotizacion->calcularTotal());
            @endphp
            <form method="POST" action="{{ route('ventas.store') }}" class="mt-6 space-y-4 tarjeta"
                  onsubmit="return confirm('¿Convertir {{ $cotizacion->codigo }} en venta? Se descontará el inventario.')">
                @csrf
                <input type="hidden" name="cotizacion_id" value="{{ $cotizacion->id }}">
                <h2 class="text-lg font-semibold">Convertir en venta</h2>
                <p class="text-sm text-tinta-suave">Se venden las mismas líneas al precio cotizado, más ISV. Total a cobrar: <span class="font-mono font-medium text-tinta">L {{ number_format($totalConIsv, 2) }}</span>.</p>
                @include('ventas._pago', ['venta' => null, 'total' => $totalConIsv])
                @error('cotizacion_id')<p class="text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn-primario">Convertir en venta</button>
            </form>
        @endcan
    @endif

    <a href="{{ route('cotizaciones.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
