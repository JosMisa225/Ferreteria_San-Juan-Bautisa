@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="mb-2 text-sm text-gray-600">
    {{ $empleados->total() }} {{ $empleados->total() === 1 ? 'empleado' : 'empleados' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($empleados->isEmpty())
    <p class="rounded border border-dashed border-gray-300 p-6 text-center text-gray-500">
        No se encontraron empleados con esos criterios.
    </p>
@else
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <caption class="sr-only">Listado de empleados</caption>
            <thead class="bg-gray-50 text-left">
                <tr>
                    <th scope="col" class="px-3 py-2">Nombre</th>
                    <th scope="col" class="px-3 py-2">DNI</th>
                    <th scope="col" class="px-3 py-2">Cargo</th>
                    <th scope="col" class="px-3 py-2">Contratación</th>
                    <th scope="col" class="px-3 py-2">Cuenta</th>
                    <th scope="col" class="px-3 py-2"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($empleados as $empleado)
                    <tr>
                        <td class="px-3 py-2">{{ $empleado->persona?->nombreCompleto() }}</td>
                        <td class="px-3 py-2 font-mono">{{ $empleado->persona?->dni }}</td>
                        <td class="px-3 py-2">{{ $empleado->cargo?->nombre }}</td>
                        <td class="px-3 py-2">{{ $empleado->fecha_contratacion?->format('d/m/Y') }}</td>
                        <td class="px-3 py-2">
                            @if ($empleado->usuario)
                                <span class="font-mono">{{ $empleado->usuario->name }}</span>
                                <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs">{{ $empleado->usuario->rol?->nombre }}</span>
                                @if ($papelera)<span class="ml-1 text-xs text-red-700">sin acceso</span>@endif
                            @else
                                <span class="text-gray-500">Sin cuenta</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <div class="flex justify-end gap-2">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('empleados.restore', $empleado->id) }}"
                                          onsubmit="return confirm('¿Restaurar a {{ $empleado->persona?->nombreCompleto() }}? Su cuenta volverá a tener acceso.')">
                                        @csrf
                                        <button type="submit" class="text-green-700 hover:underline">Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('empleados.show', $empleado->id) }}" class="text-blue-700 hover:underline">Ver</a>
                                    <a href="{{ route('empleados.edit', $empleado->id) }}" class="text-blue-700 hover:underline">Editar</a>
                                    @if ($empleado->usuario?->id !== auth()->id())
                                        <form method="POST" action="{{ route('empleados.destroy', $empleado->id) }}"
                                              onsubmit="return confirm('¿Dar de baja a {{ $empleado->persona?->nombreCompleto() }}? Su cuenta perderá el acceso de inmediato.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-700 hover:underline">Dar de baja</button>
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
        {{ $empleados->links() }}
    </div>
@endif
