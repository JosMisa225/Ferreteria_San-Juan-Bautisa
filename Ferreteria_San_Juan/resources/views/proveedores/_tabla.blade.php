@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-tinta-suave">
    {{ $proveedores->total() }} {{ $proveedores->total() === 1 ? 'proveedor' : 'proveedores' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($proveedores->isEmpty())
    <p class="rounded border border-dashed border-linea p-6 text-center text-tinta-suave">
        No se encontraron proveedores con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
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
                            <div class="flex justify-end gap-1">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('proveedores.restore', $proveedor->id) }}">
                                        @csrf
                                        <button type="submit" class="tabla-accion text-green-800">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('proveedores.show', $proveedor->id) }}" class="tabla-accion text-marca">Ver</a>
                                    <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="tabla-accion text-marca">Editar</a>
                                    <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                                          onsubmit="return confirm('¿Enviar el proveedor {{ $proveedor->empresa->razon_social }} a la papelera?')">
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
        {{ $proveedores->links() }}
    </div>
@endif
