@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-gray-600">
    {{ $ventas->total() }} {{ $ventas->total() === 1 ? 'venta' : 'ventas' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($ventas->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron ventas con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de ventas</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">N.º</th>
                    <th scope="col" class="px-3 py-2">Factura</th>
                    <th scope="col" class="px-3 py-2">Fecha</th>
                    <th scope="col" class="px-3 py-2">Cliente</th>
                    <th scope="col" class="px-3 py-2">Pago</th>
                    <th scope="col" class="px-3 py-2">Estado</th>
                    <th scope="col" class="px-3 py-2 text-right">Total (L)</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($ventas as $venta)
                    <tr>
                        <td class="px-3 py-2 font-mono">{{ $venta->id }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $venta->factura?->numero() ?? 'Sin factura' }}</td>
                        <td class="px-3 py-2">{{ $venta->fecha?->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">
                            {{ $venta->nombreCliente() }}
                            @if ($venta->cotizacion)
                                <span class="block text-xs text-gray-500">de {{ $venta->cotizacion->codigo }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">{{ $venta->metodoPago?->nombre }}</td>
                        <td class="px-3 py-2">@include('ventas._estado', ['estado' => $venta->estado])</td>
                        <td class="px-3 py-2 text-right">{{ number_format((float) $venta->total, 2) }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('ventas.restore', $venta->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('ventas.show', $venta->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    @if ($venta->estaPagada())
                                        <a href="{{ route('ventas.edit', $venta->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    @else
                                        <form method="POST" action="{{ route('ventas.destroy', $venta->id) }}"
                                              onsubmit="return confirm('¿Enviar la venta {{ $venta->id }} a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $ventas->links() }}
    </div>
@endif
