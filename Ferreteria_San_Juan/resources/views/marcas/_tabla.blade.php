@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $marcas->total() }} {{ $marcas->total() === 1 ? 'marca' : 'marcas' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($marcas->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron marcas con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de marcas</caption>
            <thead>
                <tr>
                    <th scope="col">Marca</th>
                    <th scope="col" class="text-right">Productos</th>
                    <th scope="col">Distribuida por</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($marcas as $marca)
                    <tr>
                        <td class="font-medium">{{ $marca->nombre }}</td>
                        <td class="text-right font-mono">{{ $marca->productos_count }}</td>
                        <td class="min-w-40 text-sm">{{ $marca->proveedores->map(fn ($p) => $p->empresa?->razon_social)->filter()->join(', ') ?: '—' }}</td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('marcas.restore', $marca->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('marcas.show', $marca->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('marcas.edit', $marca->id) }}" class="tabla-accion text-marca">Editar</a>
                                    <form method="POST" action="{{ route('marcas.destroy', $marca->id) }}"
                                          onsubmit="return confirm('¿Enviar la marca {{ $marca->nombre }} a la papelera?')">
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
        {{ $marcas->links() }}
    </div>
@endif
