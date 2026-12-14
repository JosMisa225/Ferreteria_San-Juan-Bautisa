@extends('layouts.app')

@section('title', 'Ruta '.$ruta->codigo)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Ruta <span class="font-mono">{{ $ruta->codigo }}</span></h1>
            @php
                $entregas = $ruta->entregas;
                $pendientes = $entregas->filter->estaPendiente();
                $marcadas = $entregas->count() - $pendientes->count();
                $paso = match (true) {
                    $ruta->tieneEstado('Programada') && $entregas->isEmpty() => 'Asígnele pedidos desde cada pedido a domicilio antes de iniciarla.',
                    $ruta->tieneEstado('Programada') => 'Lista para salir cuando sus pedidos estén preparados y tenga conductor.',
                    $ruta->tieneEstado('En curso') => "En camino: {$marcadas} de {$entregas->count()} entregas marcadas por el repartidor.",
                    $ruta->tieneEstado('De regreso') => 'Todas las entregas están marcadas. Finalícela cuando el vehículo llegue a la ferretería.',
                    default => null,
                };
            @endphp
            <p class="mt-1 flex flex-wrap items-center gap-2">
                @include('rutas._estado', ['estado' => $ruta->estado])
                @if ($paso)<span class="text-sm text-tinta-suave">{{ $paso }}</span>@endif
            </p>
            @if ($ruta->tieneEstado('En curso') && $entregas->isNotEmpty())
                <div class="mt-3 h-2 w-64 max-w-full overflow-hidden rounded-full bg-slate-200" role="progressbar"
                     aria-valuemin="0" aria-valuemax="{{ $entregas->count() }}" aria-valuenow="{{ $marcadas }}" aria-label="Entregas marcadas">
                    <div class="h-full rounded-full bg-marca" style="width: {{ round($marcadas / $entregas->count() * 100) }}%"></div>
                </div>
            @endif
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
            @elseif ($ruta->tieneEstado('De regreso'))
                @can('usar', 'rutas.finalizar')
                    <form method="POST" action="{{ route('rutas.finalizar', $ruta->id) }}"
                          onsubmit="return confirm('¿El vehículo ya regresó? Se registrará la hora de regreso.')">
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

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Entregas</h2>
        @forelse ($entregas as $entrega)
            @include('rutas._entrega', ['volver' => 'ruta'])
        @empty
            <p class="text-tinta-suave">Aún no lleva pedidos. Se asignan desde el detalle de cada pedido a domicilio.</p>
        @endforelse
    </section>

    <a href="{{ route('rutas.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
