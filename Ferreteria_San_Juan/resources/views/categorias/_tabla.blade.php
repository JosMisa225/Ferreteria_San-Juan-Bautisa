@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $categorias->total() }} {{ $categorias->total() === 1 ? 'categoría' : 'categorías' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($categorias->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron categorías con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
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
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('categorias.restore', $categoria->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('categorias.show', $categoria->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('categorias.edit', $categoria->id) }}" class="tabla-accion text-marca">Editar</a>
                                    <form method="POST" action="{{ route('categorias.destroy', $categoria->id) }}"
                                          onsubmit="return confirm('¿Enviar la categoría {{ $categoria->nombre }} a la papelera?')">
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
        {{ $categorias->links() }}
    </div>
@endif
