@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $cotizaciones->total() }} {{ $cotizaciones->total() === 1 ? 'cotización' : 'cotizaciones' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($cotizaciones->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron cotizaciones con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de cotizaciones</caption>
            <thead>
                <tr>
                    <th scope="col">Código</th>
                    <th scope="col">Cliente</th>
                    <th scope="col">Fecha</th>
                    <th scope="col">Vence</th>
                    <th scope="col">Estado</th>
                    <th scope="col" class="text-right">Total con ISV (L)</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($cotizaciones as $cotizacion)
                    <tr>
                        <td class="font-mono">{{ $cotizacion->codigo }}</td>
                        <td>{{ $cotizacion->cliente?->nombreMostrar() ?? '—' }}</td>
                        <td>{{ $cotizacion->fecha?->format('d/m/Y') }}</td>
                        <td>{{ $cotizacion->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td>@include('cotizaciones._estado', ['estado' => $cotizacion->estado])</td>
                        <td class="text-right">{{ number_format(\App\Models\Cotizacion::conIsv((float) $cotizacion->total), 2) }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('cotizaciones.restore', $cotizacion->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('cotizaciones.show', $cotizacion->id) }}" class="tabla-accion text-marca">Ver</a>
                                    @if ($cotizacion->esPendiente())
                                        <a href="{{ route('cotizaciones.edit', $cotizacion->id) }}" class="tabla-accion text-marca">Editar</a>
                                    @endif
                                    @if ($cotizacion->estado?->nombre !== 'Convertida')
                                        <form method="POST" action="{{ route('cotizaciones.destroy', $cotizacion->id) }}"
                                              onsubmit="return confirm('¿Enviar la cotización {{ $cotizacion->codigo }} a la papelera?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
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
        {{ $cotizaciones->links() }}
    </div>
@endif
