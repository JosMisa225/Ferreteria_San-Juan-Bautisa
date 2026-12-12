@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-tinta-suave">
    {{ $compras->total() }} {{ $compras->total() === 1 ? 'compra' : 'compras' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($compras->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron compras con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de compras</caption>
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Proveedor</th>
                    <th scope="col">Factura del proveedor</th>
                    <th scope="col" class="text-right">Líneas</th>
                    <th scope="col" class="text-right">Total (L)</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($compras as $compra)
                    <tr>
                        <td class="font-mono">#{{ $compra->id }}</td>
                        <td>{{ $compra->fecha?->format('d/m/Y H:i') }}</td>
                        <td>{{ $compra->proveedor?->empresa?->razon_social }}</td>
                        <td class="font-mono">{{ $compra->numero_factura_proveedor }}</td>
                        <td class="text-right">{{ $compra->detalles_count }}</td>
                        <td class="text-right font-mono">{{ number_format((float) $compra->total_calculado, 2) }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('compras.restore', $compra->id) }}"
                                          onsubmit="return confirm('¿Restaurar la compra #{{ $compra->id }}? Su mercadería se sumará de nuevo al inventario.')">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('compras.show', $compra->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('compras.edit', $compra->id) }}" class="tabla-accion text-marca">Editar</a>
                                    <form method="POST" action="{{ route('compras.destroy', $compra->id) }}"
                                          onsubmit="return confirm('¿Enviar la compra #{{ $compra->id }} a la papelera? Su mercadería se restará del inventario.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $compras->links() }}
    </div>
@endif
