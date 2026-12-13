@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $categorias->total() }} {{ $categorias->total() === 1 ? 'categoría' : 'categorías' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($categorias->isEmpty())
    <p class="listado-vacio">
        No se encontraron categorías con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de categorías</caption>
            <thead>
                <tr>
                    <th scope="col">Categoría</th>
                    <th scope="col">Prefijo</th>
                    <th scope="col" class="text-right">Productos</th>
                    <th scope="col">La surten</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categorias as $categoria)
                    <tr>
                        <td class="font-medium">{{ $categoria->nombre }}</td>
                        <td class="font-mono">{{ $categoria->prefijo }}-</td>
                        <td class="text-right font-mono">{{ $categoria->productos_count }}</td>
                        <td class="min-w-40 text-sm">{{ $categoria->proveedores->map(fn ($p) => $p->empresa?->razon_social)->filter()->join(', ') ?: '—' }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('categorias.restore', $categoria->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('categorias.show', $categoria->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('categorias.edit', $categoria->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    <form method="POST" action="{{ route('categorias.destroy', $categoria->id) }}"
                                          onsubmit="return confirm('¿Enviar la categoría {{ $categoria->nombre }} a la papelera?')">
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
        {{ $categorias->links() }}
    </div>
@endif
