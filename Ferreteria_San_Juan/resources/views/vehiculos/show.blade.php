@extends('layouts.app')

@section('title', 'Vehículo '.$vehiculo->placa)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Vehículo {{ $vehiculo->placa }}</h1>
        <div class="flex gap-2">
            <a href="{{ route('vehiculos.edit', $vehiculo->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            <form method="POST" action="{{ route('vehiculos.destroy', $vehiculo->id) }}"
                  onsubmit="return confirm('¿Enviar este vehículo a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-3">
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
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <a href="{{ route('vehiculos.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
