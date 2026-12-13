{{-- Pedidos de una venta o de una ruta. Recibe $pedidos, $titulo y, opcional, $conProductos (qué llevó cada entrega). --}}
@php($conProductos ??= false)
@if ($pedidos->isNotEmpty())
    <section class="mt-6 overflow-x-auto tarjeta">
        <table class="tabla">
            <caption class="mb-2 text-left text-lg font-medium">{{ $titulo }}</caption>
            <thead>
                <tr>
                    <th scope="col">Pedido</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Entrega</th>
                    @if ($conProductos)<th scope="col">Productos</th>@endif
                    <th scope="col">Estado</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pedidos as $pedido)
                    <tr>
                        <td><a href="{{ route('pedidos.show', $pedido->id) }}" class="enlace font-mono">{{ $pedido->codigo }}</a></td>
                        <td>{{ $pedido->cliente?->nombreMostrar() }}</td>
                        <td>{{ $pedido->direccion?->textoCompleto() ?? 'Retiro en tienda' }}</td>
                        @if ($conProductos)
                            <td>
                                <ul class="space-y-0.5 text-sm">
                                    @foreach ($pedido->detalles as $linea)
                                        <li><span class="font-mono">{{ (float) $linea->cantidad }} {{ $linea->producto?->unidadMedida?->abreviatura }}</span> · {{ $linea->producto?->nombre }}</li>
                                    @endforeach
                                </ul>
                            </td>
                        @endif
                        <td>@include('pedidos._estado', ['estado' => $pedido->estado])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endif
