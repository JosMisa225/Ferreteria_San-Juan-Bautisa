{{--
    Ficha de venta como comprobante interno: encabezado con estado y total, datos
    de la operación, productos con resumen financiero y las entregas. Una venta
    anulada se marca en el encabezado y con el motivo arriba de todo.
    Los montos se muestran tal como están guardados (no se recalcula nada).
--}}
@extends('layouts.app')

@section('title', 'Venta #'.$venta->id)

@php
    $anulada = ! $venta->estaPagada();
    $lempiras = fn ($monto) => 'L '.number_format((float) $monto, 2);
@endphp

@section('content')
    <x-ficha titulo="Venta #{{ $venta->id }}" icono="venta" :volver="route('ventas.index')" @class(['border-red-300' => $anulada])>
        <x-slot:estado>
            @include('ventas._estado', ['estado' => $venta->estado])
        </x-slot:estado>
        <x-slot:meta>
            <span class="font-mono">{{ $venta->factura ? 'Factura '.$venta->factura->numero() : 'Sin factura' }}</span>
            · {{ $venta->fecha?->format('d/m/Y H:i') }}
        </x-slot:meta>
        <x-slot:acciones>
            @if ($venta->factura)
                @can('usar', 'ventas.factura')
                    <a href="{{ route('ventas.factura', $venta->id) }}" class="btn btn-secundario"><x-icono nombre="imprimir" class="size-4" /> Ver factura</a>
                @endcan
                @can('usar', 'ventas.factura-pdf')
                    <a href="{{ route('ventas.factura-pdf', $venta->id) }}" class="btn btn-secundario"><x-icono nombre="documento" class="size-4" /> PDF</a>
                @endcan
            @endif
            @if ($porEntregar)
                @can('usar', 'pedidos.create')
                    <a href="{{ route('pedidos.create', ['venta' => $venta->id]) }}" class="btn btn-primario"><x-icono nombre="camion" class="size-4" /> Programar entrega</a>
                @endcan
            @endif
            @if (! $anulada)
                @can('usar', 'ventas.edit')
                    <a href="{{ route('ventas.edit', $venta->id) }}" class="btn btn-secundario"><x-icono nombre="lapiz" class="size-4" /> Editar cobro</a>
                @endcan
                @can('usar', 'ventas.anular')
                    <button type="button" data-abrir-dialogo="dialogo-anular" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="baja" class="size-4" /> Anular</button>
                    <x-dialogo-motivo id="dialogo-anular" titulo="Anular venta #{{ $venta->id }}" :accion="route('ventas.anular', $venta->id)"
                                      boton="Anular venta" etiqueta="¿Por qué se anula?"
                                      aviso="Los productos regresarán al inventario. Esta acción no se puede deshacer." />
                @endcan
            @else
                @can('usar', 'ventas.destroy')
                    <form method="POST" action="{{ route('ventas.destroy', $venta->id) }}"
                          onsubmit="return confirm('¿Enviar esta venta anulada a la papelera?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                    </form>
                @endcan
            @endif
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Total" destacado mono><span @class(['line-through decoration-red-700/60' => $anulada])>{{ $lempiras($venta->total) }}</span>@if ($anulada)<span class="sr-only"> (anulada)</span>@endif</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Método de pago">{{ $venta->metodoPago?->nombre ?? '—' }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Productos">{{ $venta->detalles->count() }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Entregas">{{ $venta->pedidos->count() ?: 'En tienda' }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('venta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @if ($anulada)
        <div class="mb-6 flex gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="note">
            <x-icono nombre="alerta" class="mt-0.5 size-5 shrink-0" />
            <div>
                <p class="font-semibold">Venta anulada: no cuenta en los ingresos y sus productos regresaron al inventario.</p>
                @if ($venta->anulacion)
                    <p class="mt-1">Motivo: {{ $venta->anulacion->motivo }}</p>
                    <p class="mt-1 text-sm">{{ $venta->anulacion->registradoPor() }}</p>
                @endif
            </div>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-start">
        {{-- Productos y resumen financiero, como en el comprobante. --}}
        <div class="min-w-0 space-y-6">
            <x-ficha-seccion titulo="Productos" icono="producto" plano>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <caption class="sr-only">Productos de la venta #{{ $venta->id }}</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="pl-4 sm:pl-5">Producto</th>
                                <th scope="col" class="text-right">Cantidad</th>
                                <th scope="col" class="text-right">Precio (L)</th>
                                <th scope="col" class="pr-4 text-right sm:pr-5">Subtotal (L)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($venta->detalles as $linea)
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
                    <div class="flex justify-between gap-4"><dt class="text-tinta-suave">Subtotal</dt><dd class="font-mono">{{ $lempiras($venta->subtotal) }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-tinta-suave">ISV</dt><dd class="font-mono">{{ $lempiras($venta->impuesto) }}</dd></div>
                    <div class="flex justify-between gap-4 border-t border-linea pt-2 text-base"><dt class="font-semibold">Total</dt><dd @class(['font-mono text-lg font-semibold', 'line-through decoration-red-700/60' => $anulada])>{{ $lempiras($venta->total) }}</dd></div>
                </dl>
            </x-ficha-seccion>

            <x-ficha-seccion titulo="Cliente" icono="usuario">
                @if ($venta->cliente)
                    <p class="font-medium">
                        @can('usar', 'clientes.show')
                            <a href="{{ route('clientes.show', $venta->cliente->id) }}" class="enlace">{{ $venta->nombreCliente() }}</a>
                        @else
                            {{ $venta->nombreCliente() }}
                        @endcan
                    </p>
                    <p class="font-mono text-sm text-tinta-suave">{{ $venta->cliente->documento() ?? 'Sin documento' }}</p>
                @else
                    <p class="font-medium">Consumidor final</p>
                @endif
            </x-ficha-seccion>
        </div>

        <div class="space-y-6">
            <x-ficha-seccion titulo="Cobro" icono="billete">
                <dl class="space-y-3">
                    <x-dato etiqueta="Forma de pago">{{ $venta->descripcionCobro() }}</x-dato>
                    <x-dato etiqueta="Vendedor">{{ $venta->empleado?->persona?->nombreCompleto() }}</x-dato>
                    <x-dato etiqueta="Cotización de origen" mono>
                        @if ($venta->cotizacion)
                            @can('usar', 'cotizaciones.show')
                                <a href="{{ route('cotizaciones.show', $venta->cotizacion->id) }}" class="enlace">{{ $venta->cotizacion->codigo }}</a>
                            @else
                                {{ $venta->cotizacion->codigo }}
                            @endcan
                        @endif
                    </x-dato>
                    <x-dato etiqueta="CAI" mono>{{ $venta->factura?->cai?->codigo }}</x-dato>
                    <x-dato etiqueta="Observación">{{ $venta->observacion }}</x-dato>
                </dl>
            </x-ficha-seccion>
        </div>
    </div>

    @include('pedidos._resumen', ['pedidos' => $venta->pedidos, 'titulo' => 'Entregas', 'conProductos' => true])

    <x-auditoria :modelo="$venta" />
@endsection
