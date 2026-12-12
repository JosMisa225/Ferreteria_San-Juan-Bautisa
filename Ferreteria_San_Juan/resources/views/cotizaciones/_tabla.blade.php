@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-gray-600">
    {{ $cotizaciones->total() }} {{ $cotizaciones->total() === 1 ? 'cotización' : 'cotizaciones' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($cotizaciones->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron cotizaciones con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de cotizaciones</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Código</th>
                    <th scope="col" class="px-3 py-2">Cliente</th>
                    <th scope="col" class="px-3 py-2">Fecha</th>
                    <th scope="col" class="px-3 py-2">Vence</th>
                    <th scope="col" class="px-3 py-2">Estado</th>
                    <th scope="col" class="px-3 py-2 text-right">Total (L)</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($cotizaciones as $cotizacion)
                    <tr>
                        <td class="px-3 py-2 font-mono">{{ $cotizacion->codigo }}</td>
                        <td class="px-3 py-2">{{ $cotizacion->cliente?->nombreMostrar() ?? '—' }}</td>
                        <td class="px-3 py-2">{{ $cotizacion->fecha?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">{{ $cotizacion->fecha_vencimiento?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">@include('cotizaciones._estado', ['estado' => $cotizacion->estado])</td>
                        <td class="px-3 py-2 text-right">{{ number_format((float) $cotizacion->total, 2) }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('cotizaciones.restore', $cotizacion->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('cotizaciones.show', $cotizacion->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    @if ($cotizacion->esPendiente())
                                        <a href="{{ route('cotizaciones.edit', $cotizacion->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    @endif
                                    @if ($cotizacion->estado?->nombre !== 'Convertida')
                                        <form method="POST" action="{{ route('cotizaciones.destroy', $cotizacion->id) }}"
                                              onsubmit="return confirm('¿Enviar la cotización {{ $cotizacion->codigo }} a la papelera?')">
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
        {{ $cotizaciones->links() }}
    </div>
@endif
