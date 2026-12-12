@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-gray-600">
    {{ $compras->total() }} {{ $compras->total() === 1 ? 'compra' : 'compras' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($compras->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron compras con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de compras</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">N.º</th>
                    <th scope="col" class="px-3 py-2">Fecha</th>
                    <th scope="col" class="px-3 py-2">Proveedor</th>
                    <th scope="col" class="px-3 py-2">Factura del proveedor</th>
                    <th scope="col" class="px-3 py-2 text-right">Líneas</th>
                    <th scope="col" class="px-3 py-2 text-right">Total (L)</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($compras as $compra)
                    <tr>
                        <td class="px-3 py-2 font-mono">#{{ $compra->id }}</td>
                        <td class="px-3 py-2">{{ $compra->fecha?->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">{{ $compra->proveedor?->empresa?->razon_social }}</td>
                        <td class="px-3 py-2 font-mono">{{ $compra->numero_factura_proveedor }}</td>
                        <td class="px-3 py-2 text-right">{{ $compra->detalles_count }}</td>
                        <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $compra->total_calculado, 2) }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('compras.restore', $compra->id) }}"
                                          onsubmit="return confirm('¿Restaurar la compra #{{ $compra->id }}? Su mercadería se sumará de nuevo al inventario.')">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('compras.show', $compra->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('compras.edit', $compra->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('compras.destroy', $compra->id) }}"
                                          onsubmit="return confirm('¿Enviar la compra #{{ $compra->id }} a la papelera? Su mercadería se restará del inventario.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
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
