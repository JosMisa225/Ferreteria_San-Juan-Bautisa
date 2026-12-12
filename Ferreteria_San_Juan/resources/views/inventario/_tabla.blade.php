@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
    $num = fn ($valor) => rtrim(rtrim(number_format((float) $valor, 2, '.', ','), '0'), '.');
@endphp

<p class="mb-2 text-sm text-gray-600">
    {{ $movimientos->total() }} {{ $movimientos->total() === 1 ? 'movimiento' : 'movimientos' }}{{ $papelera ? ' en la papelera' : '' }}
    @if ($producto && ! $papelera)
        · Existencia actual de <strong>{{ $producto->nombre }}</strong>: {{ $num($producto->existencia) }} {{ $producto->unidadMedida?->abreviatura }}
    @endif
</p>

@if ($movimientos->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron movimientos con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Movimientos de inventario</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Fecha</th>
                    <th scope="col" class="px-3 py-2">Producto</th>
                    <th scope="col" class="px-3 py-2">Tipo</th>
                    <th scope="col" class="px-3 py-2 text-right">Cantidad</th>
                    @if ($conSaldo)
                        <th scope="col" class="px-3 py-2 text-right">Saldo</th>
                    @endif
                    <th scope="col" class="px-3 py-2">Origen</th>
                    <th scope="col" class="px-3 py-2">Observación</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($movimientos as $movimiento)
                    @php
                        $signo = $movimiento->cantidadConSigno();
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap px-3 py-2">{{ $movimiento->fecha?->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">{{ $movimiento->producto?->codigo }} · {{ $movimiento->producto?->nombre }}</td>
                        <td class="px-3 py-2">{{ $movimiento->tipo?->nombre }}</td>
                        <td class="px-3 py-2 text-right font-mono {{ $signo >= 0 ? 'text-green-700' : 'text-red-700' }}">
                            {{ $signo >= 0 ? '+' : '−' }}{{ $num(abs($signo)) }}
                        </td>
                        @if ($conSaldo)
                            <td class="px-3 py-2 text-right font-mono">{{ $num($movimiento->saldo) }}</td>
                        @endif
                        <td class="whitespace-nowrap px-3 py-2">
                            @if ($movimiento->compra_id)
                                <a href="{{ route('compras.show', $movimiento->compra_id) }}" class="text-blue-700 hover:underline">{{ $movimiento->origen() }}</a>
                            @elseif ($movimiento->venta_id)
                                <a href="{{ route('ventas.show', $movimiento->venta_id) }}" class="text-blue-700 hover:underline">{{ $movimiento->origen() }}</a>
                            @else
                                {{ $movimiento->origen() }}
                            @endif
                        </td>
                        <td class="px-3 py-2 text-gray-600">{{ $movimiento->observacion ?? '—' }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('inventario.restore', $movimiento->id) }}"
                                          onsubmit="return confirm('¿Restaurar este ajuste? Se aplicará de nuevo a la existencia.')">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('inventario.show', $movimiento->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    @if ($movimiento->esAjusteManual())
                                        <a href="{{ route('inventario.edit', $movimiento->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                        <form method="POST" action="{{ route('inventario.destroy', $movimiento->id) }}"
                                              onsubmit="return confirm('¿Enviar este ajuste a la papelera? Su efecto en la existencia se deshará.')">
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
        {{ $movimientos->links() }}
    </div>
@endif
