@extends('layouts.app')

@section('title', 'Dirección')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">Dirección de entrega</h1>
            <p class="mt-1 text-sm text-tinta-suave">
                Cliente: <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="enlace">{{ $direccion->cliente?->nombreMostrar() }}</a>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('usar', 'direcciones.edit')
                <a href="{{ route('direcciones.edit', $direccion->id) }}" class="btn btn-primario">Editar</a>
            @endcan
            @can('usar', 'direcciones.destroy')
                <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                      onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="volver" value="cliente">
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endcan
        </div>
    </div>

    @error('direccion')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-3">
        @foreach ([
            'Dirección' => $direccion->direccion,
            'Ciudad' => $direccion->ciudad,
            'Referencia' => $direccion->referencia ?? '—',
            'Registrada' => $direccion->created_at?->format('d/m/Y H:i').' por usuario #'.$direccion->created_by,
            'Última edición' => $direccion->updated_by ? $direccion->updated_at?->format('d/m/Y H:i').' por usuario #'.$direccion->updated_by : '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <a href="{{ route('clientes.show', $direccion->cliente_id) }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al cliente</a>
@endsection
