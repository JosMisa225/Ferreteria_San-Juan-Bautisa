@extends('layouts.app')

@section('title', 'Ruta '.$ruta->codigo)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Ruta <span class="font-mono">{{ $ruta->codigo }}</span></h1>
            <p class="mt-1">@include('rutas._estado', ['estado' => $ruta->estado])</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($ruta->tieneEstado('Programada'))
                @can('usar', 'rutas.iniciar')
                    <form method="POST" action="{{ route('rutas.iniciar', $ruta->id) }}"
                          onsubmit="return confirm('¿Iniciar la ruta? Se registrará la hora de salida y ya no se podrá editar.')">
                        @csrf
                        <button type="submit" class="btn btn-primario">Iniciar ruta</button>
                    </form>
                @endcan
                @can('usar', 'rutas.edit')
                    <a href="{{ route('rutas.edit', $ruta->id) }}" class="btn btn-secundario">Editar</a>
                @endcan
                @can('usar', 'rutas.cancelar')
                    <form method="POST" action="{{ route('rutas.cancelar', $ruta->id) }}"
                          onsubmit="return confirm('¿Cancelar esta ruta? No se podrá reactivar.')">
                        @csrf
                        <button type="submit" class="btn btn-peligro">Cancelar ruta</button>
                    </form>
                @endcan
            @elseif ($ruta->tieneEstado('En curso'))
                @can('usar', 'rutas.finalizar')
                    <form method="POST" action="{{ route('rutas.finalizar', $ruta->id) }}"
                          onsubmit="return confirm('¿Finalizar la ruta? Se registrará la hora de regreso.')">
                        @csrf
                        <button type="submit" class="btn btn-primario">Finalizar ruta</button>
                    </form>
                @endcan
            @endif
            @if ($ruta->tieneEstado('Programada', 'Cancelada'))
                @can('usar', 'rutas.destroy')
                    <form method="POST" action="{{ route('rutas.destroy', $ruta->id) }}"
                          onsubmit="return confirm('¿Enviar esta ruta a la papelera?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-peligro">Eliminar</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>

    @error('ruta')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Vehículo' => $ruta->vehiculo?->descripcion(),
            'Fecha' => $ruta->fecha?->format('d/m/Y'),
            'Salida' => $ruta->hora_salida?->format('d/m/Y H:i') ?? '—',
            'Regreso' => $ruta->hora_regreso?->format('d/m/Y H:i') ?? '—',
            'Registrada' => $ruta->registradoPor(),
            'Última edición' => $ruta->editadoPor() ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
        @if ($ruta->observacion)
            <div class="sm:col-span-2 lg:col-span-4">
                <dt class="text-sm text-tinta-suave">Observación</dt>
                <dd class="whitespace-pre-line">{{ $ruta->observacion }}</dd>
            </div>
        @endif
    </dl>

    <section class="mt-6 overflow-x-auto tarjeta">
        <table class="tabla">
            <caption class="mb-2 text-left text-lg font-medium">Personal</caption>
            <thead>
                <tr>
                    <th scope="col">Empleado</th>
                    <th scope="col">Rol en la ruta</th>
                    <th scope="col">Cargo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ruta->personal as $participacion)
                    <tr>
                        <td>{{ $participacion->nombreEmpleado() }}</td>
                        <td>{{ $participacion->rol?->nombre }}</td>
                        <td>{{ $participacion->empleado?->cargo?->nombre }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-tinta-suave">Sin personal asignado: edite la ruta para elegir conductor y repartidores antes de iniciarla.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>

    @include('pedidos._resumen', ['pedidos' => $ruta->pedidos, 'titulo' => 'Pedidos'])
    @if ($ruta->pedidos->isEmpty() && $ruta->tieneEstado('Programada'))
        <p class="mt-6 text-sm text-tinta-suave">Aún no lleva pedidos. Se asignan desde el detalle de cada pedido a domicilio.</p>
    @endif

    <a href="{{ route('rutas.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
