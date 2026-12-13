@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="listado-resumen">
    {{ $proveedores->total() }} {{ $proveedores->total() === 1 ? 'proveedor' : 'proveedores' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($proveedores->isEmpty())
    <p class="listado-vacio">
        No se encontraron proveedores con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de proveedores</caption>
            <thead>
                <tr>
                    <th scope="col">Razón social</th>
                    <th scope="col">RTN</th>
                    <th scope="col">Teléfonos</th>
                    <th scope="col">Correo</th>
                    <th scope="col">Surte</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($proveedores as $proveedor)
                    <tr>
                        <td>
                            {{ $proveedor->empresa->razon_social }}
                            @if ($proveedor->empresa->cliente)
                                <span class="insignia ml-1 bg-blue-100 text-blue-800">También cliente</span>
                            @endif
                        </td>
                        <td class="font-mono">{{ $proveedor->empresa->rtn }}</td>
                        <td>{{ $proveedor->empresa->telefonos->pluck('numero')->join(', ') ?: '—' }}</td>
                        <td>{{ $proveedor->empresa->correo ?? '—' }}</td>
                        <td class="min-w-40 text-sm">{{ $proveedor->categorias->pluck('nombre')->join(', ') ?: '—' }}</td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('proveedores.restore', $proveedor->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('proveedores.show', $proveedor->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                                          onsubmit="return confirm('¿Enviar el proveedor {{ $proveedor->empresa->razon_social }} a la papelera?')">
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
        {{ $proveedores->links() }}
    </div>
@endif
