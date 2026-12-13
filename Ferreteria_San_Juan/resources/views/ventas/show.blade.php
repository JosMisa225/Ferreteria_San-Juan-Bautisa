@extends('layouts.app')

@section('title', 'Venta #'.$venta->id)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Venta <span class="font-mono">#{{ $venta->id }}</span></h1>
            <p class="mt-1 flex items-center gap-2">
                @include('ventas._estado', ['estado' => $venta->estado])
                <span class="font-mono text-sm text-tinta-suave">{{ $venta->factura ? 'Factura '.$venta->factura->numero() : 'Sin factura' }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($venta->factura)
                @can('usar', 'ventas.factura')
                    <a href="{{ route('ventas.factura', $venta->id) }}" class="btn btn-secundario"><x-icono nombre="documento" /> Ver factura</a>
                @endcan
                @can('usar', 'ventas.factura-pdf')
                    <a href="{{ route('ventas.factura-pdf', $venta->id) }}" class="btn btn-secundario"><x-icono nombre="documento" /> Descargar PDF</a>
                @endcan
            @endif
            @if ($porEntregar)
                @can('usar', 'pedidos.create')
                    <a href="{{ route('pedidos.create', ['venta' => $venta->id]) }}" class="btn btn-primario">Programar entrega a domicilio</a>
                @endcan
            @endif
            @if ($venta->estaPagada())
                @can('usar', 'ventas.edit')
                    <a href="{{ route('ventas.edit', $venta->id) }}" class="btn btn-secundario">Editar</a>
                @endcan
                @can('usar', 'ventas.anular')
                    <button type="button" data-abrir-dialogo="dialogo-anular" class="btn btn-peligro">Anular</button>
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
                        <button type="submit" class="btn btn-peligro">Eliminar</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    @error('venta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @if ($venta->anulacion)
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4 text-red-900" role="note">
            <p class="font-semibold">Venta anulada</p>
            <p class="mt-1">Motivo: {{ $venta->anulacion->motivo }}</p>
            <p class="mt-1 text-sm">{{ $venta->anulacion->registradoPor() }}</p>
        </div>
    @endif

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Cliente' => $venta->cliente ? $venta->nombreCliente().' · '.$venta->cliente->documento() : 'Consumidor final',
            'Vendedor' => $venta->empleado?->persona?->nombreCompleto() ?: '—',
            'Fecha' => $venta->fecha?->format('d/m/Y H:i'),
            'Cobro' => $venta->descripcionCobro(),
            'Cotización' => $venta->cotizacion?->codigo ?? '—',
            'CAI' => $venta->factura?->cai?->codigo ?? '—',
            'Registrada' => $venta->registradoPor(),
            'Última edición' => $venta->editadoPor() ?? '—',
            'Observación' => $venta->observacion ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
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
                @foreach ($venta->detalles as $linea)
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
                <tr><td colspan="4" class="px-3 pt-3 text-right">Subtotal</td><td class="px-3 pt-3 text-right">L {{ number_format((float) $venta->subtotal, 2) }}</td></tr>
                <tr><td colspan="4" class="px-3 text-right">ISV</td><td class="px-3 text-right">L {{ number_format((float) $venta->impuesto, 2) }}</td></tr>
                <tr><td colspan="4" class="px-3 text-right font-medium">Total</td><td class="px-3 text-right text-lg font-semibold">L {{ number_format((float) $venta->total, 2) }}</td></tr>
            </tfoot>
        </table>
    </section>

    @include('pedidos._resumen', ['pedidos' => $venta->pedidos, 'titulo' => 'Entregas', 'conProductos' => true])

    <a href="{{ route('ventas.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
