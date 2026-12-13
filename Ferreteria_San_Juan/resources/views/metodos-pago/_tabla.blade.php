@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $metodos->total() }} {{ $metodos->total() === 1 ? 'método' : 'métodos' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($metodos->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron métodos de pago con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de métodos de pago</caption>
            <thead>
                <tr>
                    <th scope="col">Método</th>
                    <th scope="col">Al cobrar pide</th>
                    <th scope="col" class="text-right">Ventas</th>
                    <th scope="col" class="text-right">Pedidos</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($metodos as $metodo)
                    <tr>
                        <td class="font-medium">{{ $metodo->nombre }}</td>
                        <td class="text-sm">{{ $metodo->esEfectivo() ? 'Con cuánto paga (da cambio)' : 'Número de referencia' }}</td>
                        <td class="text-right font-mono">{{ $metodo->ventas_count }}</td>
                        <td class="text-right font-mono">{{ $metodo->pedidos_count }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('metodos-pago.restore', $metodo->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('metodos-pago.show', $metodo->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('metodos-pago.edit', $metodo->id) }}" class="tabla-accion text-marca">Editar</a>
                                    @unless ($metodo->esEfectivo())
                                        <form method="POST" action="{{ route('metodos-pago.destroy', $metodo->id) }}"
                                              onsubmit="return confirm('¿Enviar el método {{ $metodo->nombre }} a la papelera? Ya no aparecerá al cobrar.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
                                        </form>
                                    @endunless
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $metodos->links() }}
    </div>
@endif
