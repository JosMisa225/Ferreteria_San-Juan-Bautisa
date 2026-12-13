@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $marcas->total() }} {{ $marcas->total() === 1 ? 'marca' : 'marcas' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($marcas->isEmpty())
    <p class="listado-vacio">
        No se encontraron marcas con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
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
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('marcas.restore', $marca->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('marcas.show', $marca->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('marcas.edit', $marca->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    <form method="POST" action="{{ route('marcas.destroy', $marca->id) }}"
                                          onsubmit="return confirm('¿Enviar la marca {{ $marca->nombre }} a la papelera?')">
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
        {{ $marcas->links() }}
    </div>
@endif
