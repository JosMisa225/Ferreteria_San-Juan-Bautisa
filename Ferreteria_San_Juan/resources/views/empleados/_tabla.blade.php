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
                    <th scope="col">Empleado</th>
                    <th scope="col">Cargo</th>
                    <th scope="col">Contratación</th>
                    <th scope="col">Cuenta</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($empleados as $empleado)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-acero text-xs font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($empleado->persona?->primer_nombre ?? '', 0, 1).mb_substr($empleado->persona?->primer_apellido ?? '', 0, 1)) }}</span>
                                <span class="min-w-0">
                                    @if ($papelera)
                                        <span class="block font-medium">{{ $empleado->persona?->nombreCompleto() }}</span>
                                    @else
                                        <a href="{{ route('empleados.show', $empleado->id) }}" class="block font-medium hover:text-marca">{{ $empleado->persona?->nombreCompleto() }}</a>
                                    @endif
                                    <span class="block font-mono text-xs text-tinta-suave">{{ $empleado->persona?->dni }}{{ $empleado->persona?->correo ? ' · '.$empleado->persona->correo : '' }}</span>
                                </span>
                            </div>
                        </td>
                        <td>
                            {{ $empleado->cargo?->nombre }}
                            <span @class(['mt-0.5 flex items-center gap-1 text-xs', 'text-green-700' => ! $papelera, 'text-red-700' => $papelera])>
                                <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $papelera ? 'Dado de baja' : 'Activo' }}
                            </span>
                        </td>
                        <td>{{ $empleado->fecha_contratacion?->format('d/m/Y') }}</td>
                        <td>
                            @if ($empleado->usuario)
                                <span class="font-mono">{{ $empleado->usuario->name }}</span>
                                <span class="insignia ml-1 bg-acero/10 text-acero">{{ $empleado->usuario->rol?->nombre }}</span>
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
                                            <button type="submit" class="btn-icono hover:bg-red-50 hover:text-red-700" title="Dar de baja"><x-icono nombre="baja" /><span class="sr-only">Dar de baja</span></button>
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
