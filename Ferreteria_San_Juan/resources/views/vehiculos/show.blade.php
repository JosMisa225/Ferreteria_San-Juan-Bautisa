@extends('layouts.app')

@section('title', 'Vehículo '.$vehiculo->placa)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="titulo">Vehículo <span class="placa ml-1 text-xl">{{ $vehiculo->placa }}</span></h1>
        <div class="flex gap-2">
            @can('usar', 'vehiculos.edit')
                <a href="{{ route('vehiculos.edit', $vehiculo->id) }}" class="btn btn-primario">Editar</a>
            @endcan
            @can('usar', 'vehiculos.destroy')
                <form method="POST" action="{{ route('vehiculos.destroy', $vehiculo->id) }}"
                      onsubmit="return confirm('¿Enviar este vehículo a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endcan
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-3">
        @foreach ([
            'Tipo' => $vehiculo->tipo?->nombre,
            'Marca' => $vehiculo->modelo?->marca?->nombre,
            'Modelo' => $vehiculo->modelo?->nombre,
            'Año' => $vehiculo->anio ?? '—',
            'Color' => $vehiculo->color ?? '—',
            'Registrado' => $vehiculo->created_at?->format('d/m/Y H:i').' por usuario #'.$vehiculo->created_by,
            'Última edición' => $vehiculo->updated_by ? $vehiculo->updated_at?->format('d/m/Y H:i').' por usuario #'.$vehiculo->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <a href="{{ route('vehiculos.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
