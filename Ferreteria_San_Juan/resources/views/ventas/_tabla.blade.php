@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $ventas->total() }} {{ $ventas->total() === 1 ? 'venta' : 'ventas' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($ventas->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron ventas con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de ventas</caption>
            <thead>
                <tr>
                    <th scope="col">N.º</th>
                    <th scope="col">Factura</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Pago</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-right">Total (L)</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($ventas as $venta)
                    <tr>
                        <td class="font-mono">{{ $venta->id }}</td>
                        <td class="font-mono text-xs">{{ $venta->factura?->numero() ?? 'Sin factura' }}</td>
                        <td>{{ $venta->fecha?->format('d/m/Y H:i') }}</td>
                        <td>
                            {{ $venta->nombreCliente() }}
                            @if ($venta->cotizacion)
                                <span class="block text-sm text-tinta-suave">de {{ $venta->cotizacion->codigo }}</span>
                            @endif
                        </td>
                        <td>{{ $venta->metodoPago?->nombre }}</td>
                        <td>@include('ventas._estado', ['estado' => $venta->estado])</td>
                        <td class="text-right">{{ number_format((float) $venta->total, 2) }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    @can('usar', 'ventas.restore')
                                        <form method="POST" action="{{ route('ventas.restore', $venta->id) }}">
                                            @csrf
                                            <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                        </form>
                                    @endcan
                                @else
                                    <a href="{{ route('ventas.show', $venta->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @if ($venta->estaPagada())
                                        @can('usar', 'ventas.edit')
                                            <a href="{{ route('ventas.edit', $venta->id) }}" class="tabla-accion text-marca">Editar</a>
                                        @endcan
                                    @else
                                        @can('usar', 'ventas.destroy')
                                            <form method="POST" action="{{ route('ventas.destroy', $venta->id) }}"
                                                  onsubmit="return confirm('¿Enviar la venta {{ $venta->id }} a la papelera?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
                                            </form>
                                        @endcan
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
