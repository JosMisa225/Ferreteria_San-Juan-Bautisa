{{--
    Ficha de compra (entrada de mercadería): costo total, proveedor, documento,
    productos con su costo de adquisición y la recepción. Una compra no tiene
    estados ni ISV en la base de datos, así que no se muestran.
--}}
@extends('layouts.app')

@section('title', 'Compra #'.$compra->id)

@php
    $total = $compra->calcularTotal();
    $proveedor = $compra->proveedor;
@endphp

@section('content')
    <x-ficha titulo="Compra #{{ $compra->id }}" icono="entrada" :volver="route('compras.index')">
        <x-slot:estado>
            <span class="insignia insignia-punto bg-green-50 text-green-800">Mercadería recibida</span>
        </x-slot:estado>
        <x-slot:meta>
            {{ $proveedor?->empresa?->razon_social }} · factura <span class="font-mono">{{ $compra->numero_factura_proveedor }}</span>
        </x-slot:meta>
        <x-slot:acciones>
            @can('usar', 'compras.edit')
                <a href="{{ route('compras.edit', $compra->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @endcan
            @can('usar', 'compras.destroy')
                <form method="POST" action="{{ route('compras.destroy', $compra->id) }}"
                      onsubmit="return confirm('¿Enviar esta compra a la papelera? Su mercadería se restará del inventario.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
                </form>
            @endcan
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Costo total" destacado mono>L {{ number_format($total, 2) }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Recepción">{{ $compra->fecha?->format('d/m/Y H:i') }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Productos">{{ $compra->detalles->count() }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Unidades">{{ (float) $compra->detalles->sum('cantidad') }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('compra')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,22rem)] lg:items-start">
        <div class="min-w-0 space-y-6">
            <x-ficha-seccion titulo="Productos recibidos" icono="producto" plano>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <caption class="sr-only">Líneas de la compra</caption>
                        <thead>
                            <tr>
                                <th scope="col" class="pl-4 sm:pl-5">Producto</th>
                                <th scope="col" class="text-right">Cantidad</th>
                                <th scope="col" class="text-right">Costo unitario (L)</th>
                                <th scope="col" class="pr-4 text-right sm:pr-5">Subtotal (L)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($compra->detalles as $linea)
                                <tr>
                                    <td class="pl-4 sm:pl-5">
                                        <span class="block font-medium">{{ $linea->producto?->nombre }}</span>
                                        <span class="block font-mono text-xs text-tinta-suave">{{ $linea->producto?->codigo }}</span>
                                    </td>
                                    <td class="text-right whitespace-nowrap tabular-nums">{{ (float) $linea->cantidad }} {{ $linea->producto?->unidadMedida?->abreviatura }}</td>
                                    <td class="text-right font-mono">{{ number_format((float) $linea->costo_unitario, 2) }}</td>
                                    <td class="pr-4 text-right font-mono sm:pr-5">{{ number_format($linea->subtotal(), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="flex items-baseline justify-end gap-6 border-t border-linea px-4 py-4 sm:px-5">
                    <dt class="font-semibold">Costo total</dt>
                    <dd class="font-mono text-lg font-semibold">L {{ number_format($total, 2) }}</dd>
                </dl>
            </x-ficha-seccion>

            <x-ficha-seccion titulo="Proveedor" icono="empresa">
                @if ($proveedor)
                    <p class="font-medium">
                        @can('usar', 'proveedores.show')
                            <a href="{{ route('proveedores.show', $proveedor->id) }}" class="enlace">{{ $proveedor->empresa?->razon_social }}</a>
                        @else
                            {{ $proveedor->empresa?->razon_social }}
                        @endcan
                    </p>
                    <p class="font-mono text-sm text-tinta-suave">RTN {{ $proveedor->empresa?->rtn ?? '—' }}</p>
                    @if ($proveedor->trashed())<p class="mt-1 text-xs text-tinta-suave">El proveedor está en la papelera.</p>@endif
                @endif
            </x-ficha-seccion>
        </div>

        <div class="space-y-6">
            <x-ficha-seccion titulo="Documento y recepción" icono="documento">
                <dl class="space-y-3">
                    <x-dato etiqueta="Factura del proveedor" mono>{{ $compra->numero_factura_proveedor }}</x-dato>
                    <x-dato etiqueta="Fecha de recepción">{{ $compra->fecha?->format('d/m/Y H:i') }}</x-dato>
                    <x-dato etiqueta="Recibió">{{ $compra->empleado?->persona?->nombreCompleto() }}</x-dato>
                    @if ($compra->observacion)
                        <x-dato etiqueta="Observación">{{ $compra->observacion }}</x-dato>
                    @endif
                </dl>
            </x-ficha-seccion>
        </div>
    </div>

    <x-auditoria :modelo="$compra" />
@endsection
