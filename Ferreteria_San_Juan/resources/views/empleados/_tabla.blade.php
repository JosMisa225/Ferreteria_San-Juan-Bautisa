@php
    $papelera = ($filtros['ver'] ?? null) === 'eliminados';
@endphp

<p class="listado-resumen">
    {{ $empleados->total() }} {{ $empleados->total() === 1 ? 'empleado' : 'empleados' }}{{ $papelera ? ' en la papelera' : '' }}
</p>

@if ($empleados->isEmpty())
    <p class="listado-vacio">
        No se encontraron empleados con esos criterios.
    </p>
@else
    <div class="listado-tabla overflow-x-auto">
        <table class="tabla">
            <caption class="sr-only">Listado de empleados</caption>
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col">DNI</th>
                    <th scope="col">Cargo</th>
                    <th scope="col">Contratación</th>
                    <th scope="col">Cuenta</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($empleados as $empleado)
                    <tr>
                        <td>{{ $empleado->persona?->nombreCompleto() }}</td>
                        <td class="font-mono">{{ $empleado->persona?->dni }}</td>
                        <td>{{ $empleado->cargo?->nombre }}</td>
                        <td>{{ $empleado->fecha_contratacion?->format('d/m/Y') }}</td>
                        <td>
                            @if ($empleado->usuario)
                                <span class="font-mono">{{ $empleado->usuario->name }}</span>
                                <span class="insignia ml-1 bg-slate-100">{{ $empleado->usuario->rol?->nombre }}</span>
                                @if ($papelera)<span class="ml-1 text-xs text-red-700">sin acceso</span>@endif
                            @else
                                <span class="text-tinta-suave">Sin cuenta</span>
                            @endif
                        </td>
                        <td>
                            <div class="acciones">
                                @if ($papelera)
                                    <form method="POST" action="{{ route('empleados.restore', $empleado->id) }}"
                                          onsubmit="return confirm('¿Restaurar a {{ $empleado->persona?->nombreCompleto() }}? Su cuenta volverá a tener acceso.')">
                                        @csrf
                                        <button type="submit" class="btn btn-secundario btn-restaurar"><x-icono nombre="restaurar" class="size-4" /> Restaurar</button>
                                    </form>
                                @else
                                    <a href="{{ route('empleados.show', $empleado->id) }}" class="btn-icono" title="Ver"><x-icono nombre="ojo" /><span class="sr-only">Ver</span></a>
                                    <a href="{{ route('empleados.edit', $empleado->id) }}" class="btn-icono hover:text-marca" title="Editar"><x-icono nombre="lapiz" /><span class="sr-only">Editar</span></a>
                                    @if ($empleado->usuario?->id !== auth()->id())
                                        <form method="POST" action="{{ route('empleados.destroy', $empleado->id) }}"
                                              onsubmit="return confirm('¿Dar de baja a {{ $empleado->persona?->nombreCompleto() }}? Su cuenta perderá el acceso de inmediato.')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="tabla-accion text-red-700">Dar de baja</button>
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

    <div class="listado-paginas">
        {{ $empleados->links() }}
    </div>
@endif
