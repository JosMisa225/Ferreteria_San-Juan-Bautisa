@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $unidades->total() }} {{ $unidades->total() === 1 ? 'unidad' : 'unidades' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($unidades->isEmpty())
    <p class="listado-vacio">
        No se encontraron unidades de medida con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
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
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('unidades.restore', $unidad->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('unidades.show', $unidad->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('unidades.edit', $unidad->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    <form method="POST" action="{{ route('unidades.destroy', $unidad->id) }}"
                                          onsubmit="return confirm('¿Enviar la unidad {{ $unidad->nombre }} a la papelera?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Eliminar"><x-icono nombre="papelera" /><span class="sr-only">Eliminar</span></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="listado-paginas">
        {{ $unidades->links() }}
    </div>
@endif
