@php($papelera = ($filtros['ver'] ?? null) === 'eliminados')

<p class="mb-2 text-sm text-gray-600">
    {{ $proveedores->total() }} {{ $proveedores->total() === 1 ? 'proveedor' : 'proveedores' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($proveedores->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron proveedores con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de proveedores</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Razón social</th>
                    <th scope="col" class="px-3 py-2">RTN</th>
                    <th scope="col" class="px-3 py-2">Teléfonos</th>
                    <th scope="col" class="px-3 py-2">Correo</th>
                    <th scope="col" class="px-3 py-2 text-right">Contactos</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($proveedores as $proveedor)
                    <tr>
                        <td class="px-3 py-2">
                            {{ $proveedor->empresa->razon_social }}
                            @if ($proveedor->empresa->cliente)
                                <span class="ml-1 rounded bg-blue-100 px-1.5 py-0.5 text-xs text-blue-800">También cliente</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 font-mono">{{ $proveedor->empresa->rtn }}</td>
                        <td class="px-3 py-2">{{ $proveedor->empresa->telefonos->pluck('numero')->join(', ') ?: '—' }}</td>
                        <td class="px-3 py-2">{{ $proveedor->empresa->correo ?? '—' }}</td>
                        <td class="px-3 py-2 text-right">{{ $proveedor->contactos_count }}</td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('proveedores.restore', $proveedor->id) }}">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('proveedores.show', $proveedor->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                                          onsubmit="return confirm('¿Enviar el proveedor {{ $proveedor->empresa->razon_social }} a la papelera?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-700 hover:underline">Eliminar</button>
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
