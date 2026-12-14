@extends('layouts.app')

@section('title', 'Compra #'.$compra->id)

@section('content')
    @error('compra')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Compra #{{ $compra->id }}</h1>
            <p class="mt-1 text-sm text-tinta-suave">
                Factura del proveedor <span class="font-mono">{{ $compra->numero_factura_proveedor }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('usar', 'compras.edit')
                <a href="{{ route('compras.edit', $compra->id) }}" class="btn btn-primario">Editar</a>
            @endcan
            @can('usar', 'compras.destroy')
                <form method="POST" action="{{ route('compras.destroy', $compra->id) }}"
                      onsubmit="return confirm('¿Enviar esta compra a la papelera? Su mercadería se restará del inventario.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endcan
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <dt class="text-sm text-tinta-suave">Proveedor</dt>
            <dd class="font-medium">
                @if ($compra->proveedor)
                    @can('usar', 'proveedores.show')<a href="{{ route('proveedores.show', $compra->proveedor->id) }}" class="enlace">{{ $compra->proveedor->empresa?->razon_social }}</a>@else{{ $compra->proveedor->empresa?->razon_social }}@endcan
                    @if ($compra->proveedor->trashed()) <span class="text-sm text-tinta-suave">(en la papelera)</span> @endif
                @endif
            </dd>
        </div>
        @foreach ([
            'Fecha de recepción' => $compra->fecha?->format('d/m/Y H:i'),
            'Recibió' => $compra->empleado?->persona?->nombreCompleto() ?? '—',
            'Observación' => $compra->observacion ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Productos recibidos</h2>
        <div class="overflow-x-auto">
            <table class="tabla">
                <caption class="sr-only">Líneas de la compra</caption>
                <thead>
                    <tr>
                        <th scope="col">Producto</th>
                        <th scope="col" class="text-right">Cantidad</th>
                        <th scope="col" class="text-right">Costo unitario (L)</th>
                        <th scope="col" class="text-right">Subtotal (L)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($compra->detalles as $linea)
                        <tr>
                            <td>{{ $linea->producto?->codigo }} · {{ $linea->producto?->nombre }}</td>
                            <td class="text-right">{{ (float) $linea->cantidad }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                            <td class="text-right font-mono">{{ number_format((float) $linea->costo_unitario, 2) }}</td>
                            <td class="text-right font-mono">{{ number_format($linea->subtotal(), 2) }}</td>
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
        <p class="mt-3 text-sm text-tinta-suave">
            Registrada el {{ $compra->registradoPor() }}@if ($compra->updated_by); última edición el {{ $compra->editadoPor() }}@endif.
        </p>
    </section>

    <a href="{{ route('compras.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
