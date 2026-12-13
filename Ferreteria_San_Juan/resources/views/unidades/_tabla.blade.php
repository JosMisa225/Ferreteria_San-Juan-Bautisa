@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $unidades->total() }} {{ $unidades->total() === 1 ? 'unidad' : 'unidades' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($unidades->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron unidades de medida con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de unidades de medida</caption>
            <thead>
                <tr>
                    <th scope="col">Unidad</th>
                    <th scope="col">Abreviatura</th>
                    <th scope="col" class="text-right">Productos</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($unidades as $unidad)
                    <tr>
                        <td class="font-medium">{{ $unidad->nombre }}</td>
                        <td class="font-mono">{{ $unidad->abreviatura }}</td>
                        <td class="text-right font-mono">{{ $unidad->productos_count }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('unidades.restore', $unidad->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('unidades.show', $unidad->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('unidades.edit', $unidad->id) }}" class="tabla-accion text-marca">Editar</a>
                                    <form method="POST" action="{{ route('unidades.destroy', $unidad->id) }}"
                                          onsubmit="return confirm('¿Enviar la unidad {{ $unidad->nombre }} a la papelera?')">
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
        {{ $unidades->links() }}
    </div>
@endif
