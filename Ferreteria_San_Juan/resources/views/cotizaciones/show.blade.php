{{--
    Ficha de cotización: encabezado con código, estado e importe cotizado;
    productos con resumen; cliente, vigencia y la venta en que se convirtió
    (con su estado: si la venta se anuló se ven los dos). La conversión en
    venta es el mismo formulario de siempre (ventas.store con cotizacion_id).
--}}
@extends('layouts.app')

@section('title', $cotizacion->codigo)

@php
    $subtotal = $cotizacion->calcularTotal();
    $impuesto = \App\Models\Cotizacion::impuestoDe($subtotal);
    $total = \App\Models\Cotizacion::conIsv($subtotal);
    $lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2);
    $venta = $cotizacion->venta;
    $diasParaVencer = in_array($cotizacion->estado?->nombre, \App\Models\Cotizacion::VIGENTES, true) && $cotizacion->fecha_vencimiento
        ? (int) now()->startOfDay()->diffInDays($cotizacion->fecha_vencimiento->copy()->startOfDay(), false) : null;
@endphp

@section('content')
    <x-ficha :titulo="$cotizacion->codigo" icono="documento" :volver="route('cotizaciones.index')">
        <x-slot:estado>
            @include('cotizaciones._estado', ['estado' => $cotizacion->estado])
            @if ($venta)
                <span class="text-sm text-tinta-suave">→ venta</span>
                @include('ventas._estado', ['estado' => $venta->estado])
            @endif
        </x-slot:estado>
        <x-slot:meta>
            {{ $cotizacion->cliente?->nombreMostrar() ?? 'Sin cliente' }} · emitida el {{ $cotizacion->fecha?->format('d/m/Y') }}
        </x-slot:meta>
        <x-slot:acciones>
            @can('usar', 'cotizaciones.imprimir')
                <a href="{{ route('cotizaciones.imprimir', $cotizacion->id) }}" class="btn btn-secundario"><x-icono nombre="imprimir" class="size-4" /> Imprimir</a>
            @endcan
            @can('usar', 'cotizaciones.pdf')
                <a href="{{ route('cotizaciones.pdf', $cotizacion->id) }}" class="btn btn-secundario"><x-icono nombre="documento" class="size-4" /> PDF</a>
            @endcan
            @if ($cotizacion->esPendiente())
                @can('usar', 'cotizaciones.edit')
                    <a href="{{ route('cotizaciones.edit', $cotizacion->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
                @endcan
            @endif
            @if ($cotizacion->estado?->nombre !== 'Vendida' && auth()->user()->can('usar', 'cotizaciones.destroy'))
                <form method="POST" action="{{ route('cotizaciones.destroy', $cotizacion->id) }}"
                      onsubmit="return confirm('¿Enviar esta cotización a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endif
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Total cotizado" destacado mono>{{ $lempiras($total) }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Emitida">{{ $cotizacion->fecha?->format('d/m/Y') }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Vence">
                {{ $cotizacion->fecha_vencimiento?->format('d/m/Y') }}
                @if ($diasParaVencer !== null)
                    <span @class(['block text-xs font-normal', 'text-red-700' => $diasParaVencer < 0, 'text-amber-700' => $diasParaVencer >= 0 && $diasParaVencer <= 3, 'text-tinta-suave' => $diasParaVencer > 3])>
                        {{ $diasParaVencer < 0 ? 'venció hace '.abs($diasParaVencer).' d' : ($diasParaVencer === 0 ? 'vence hoy' : 'en '.$diasParaVencer.' d') }}
                    </span>
                @endif
            </x-ficha-cifra>
            <x-ficha-cifra etiqueta="Productos">{{ $cotizacion->detalles->count() }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('cotizacion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-start">
        <x-ficha-seccion titulo="Productos" icono="producto" plano>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <caption class="sr-only">Productos de la cotización {{ $cotizacion->codigo }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="pl-4 sm:pl-5">Producto</th>
                            <th scope="col" class="text-right">Cantidad</th>
                            <th scope="col" class="text-right">Precio (L)</th>
                            <th scope="col" class="pr-4 text-right sm:pr-5">Subtotal (L)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cotizacion->detalles as $linea)
                            <tr>
                                <td class="pl-4 sm:pl-5">
                                    <span class="block font-medium">{{ $linea->producto?->nombre }}</span>
                                    <span class="block font-mono text-xs text-tinta-suave">{{ $linea->producto?->codigo }}</span>
                                </td>
                                <td class="text-right whitespace-nowrap tabular-nums">{{ rtrim(rtrim($linea->cantidad, '0'), '.') }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                                <td class="text-right font-mono">{{ number_format((float) $linea->precio_unitario, 2) }}</td>
                                <td class="pr-4 text-right font-mono sm:pr-5">{{ number_format($linea->subtotal(), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <dl class="ml-auto max-w-xs space-y-1 border-t border-linea px-4 py-4 text-sm sm:px-5">
                <div class="flex justify-between gap-4"><dt class="text-tinta-suave">Subtotal</dt><dd class="font-mono">{{ $lempiras($subtotal) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-tinta-suave">ISV ({{ (float) config('ferreteria.isv') * 100 }} %)</dt><dd class="font-mono">{{ $lempiras($impuesto) }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-linea pt-2 text-base"><dt class="font-semibold">Total</dt><dd class="font-mono text-lg font-semibold">{{ $lempiras($total) }}</dd></div>
            </dl>
        </x-ficha-seccion>

        <div class="space-y-6">
            @if ($venta)
                <x-ficha-seccion titulo="Venta asociada" icono="venta">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        @can('usar', 'ventas.show')
                            <a href="{{ route('ventas.show', $venta->id) }}" class="enlace font-medium">Venta #{{ $venta->id }}</a>
                        @else
                            <span class="font-medium">Venta #{{ $venta->id }}</span>
                        @endcan
                        @include('ventas._estado', ['estado' => $venta->estado])
                    </div>
                    <p class="mt-1 font-mono text-xs text-tinta-suave">{{ $venta->factura ? 'Factura '.$venta->factura->numero() : 'Sin factura' }} · {{ $venta->fecha?->format('d/m/Y H:i') }}</p>
                    @unless ($venta->estaPagada())
                        <p class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-900">La venta se anuló. La cotización conserva el estado «{{ $cotizacion->estado?->nombre }}».</p>
                    @endunless
                </x-ficha-seccion>
            @endif

            <x-ficha-seccion titulo="Cliente" icono="usuario">
                @if ($cotizacion->cliente)
                    <p class="font-medium">
                        @can('usar', 'clientes.show')
                            <a href="{{ route('clientes.show', $cotizacion->cliente->id) }}" class="enlace">{{ $cotizacion->cliente->nombreMostrar() }}</a>
                        @else
                            {{ $cotizacion->cliente->nombreMostrar() }}
                        @endcan
                    </p>
                    <p class="font-mono text-sm text-tinta-suave">{{ $cotizacion->cliente->documento() ?? 'Sin documento' }}</p>
                @else
                    <p class="text-sm text-tinta-suave">Sin cliente.</p>
                @endif
                <dl class="mt-4 space-y-3 border-t border-linea pt-3">
                    <x-dato etiqueta="Elaborada por">{{ $cotizacion->empleado?->persona?->nombreCompleto() }}</x-dato>
                    @if ($cotizacion->observacion)
                        <x-dato etiqueta="Observación"><span class="font-normal whitespace-pre-line">{{ $cotizacion->observacion }}</span></x-dato>
                    @endif
                </dl>
            </x-ficha-seccion>
        </div>
    </div>

    @if (! $venta && $cotizacion->sePuedeConvertir() && ! $cotizacion->trashed())
        @can('usar', 'ventas.store')
            <form method="POST" action="{{ route('ventas.store') }}" class="mt-6 rounded-xl border-2 border-marca/30 bg-superficie p-4 shadow-superficie sm:p-5"
                  onsubmit="return confirm('¿Convertir {{ $cotizacion->codigo }} en venta? Se descontará el inventario.')">
                @csrf
                <input type="hidden" name="cotizacion_id" value="{{ $cotizacion->id }}">
                <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="flex items-center gap-2 text-sm font-semibold tracking-wide uppercase"><x-icono nombre="venta" class="size-4 text-marca" /> Convertir en venta</h2>
                    <p class="text-sm text-tinta-suave">Mismas líneas al precio cotizado, más ISV. A cobrar: <span class="font-mono font-semibold text-tinta">{{ $lempiras($total) }}</span></p>
                </div>
                <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                    @include('ventas._pago', ['venta' => null, 'total' => $total])
                    <button type="submit" class="btn btn-primario">Convertir en venta</button>
                </div>
                @error('cotizacion_id')<p class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
            </form>
        @endcan
    @endif

    <x-auditoria :modelo="$cotizacion" />
@endsection
