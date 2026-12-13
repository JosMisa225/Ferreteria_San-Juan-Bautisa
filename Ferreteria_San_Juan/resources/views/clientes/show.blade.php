@extends('layouts.app')

@section('title', $cliente->nombreMostrar())

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">{{ $cliente->nombreMostrar() }}</h1>
            <p class="text-tinta-suave">
                Cliente {{ $cliente->tipo() === 'natural' ? 'natural' : 'jurídico' }}
                @if ($cliente->empresa?->proveedor)
                    · @can('usar', 'proveedores.show')<a href="{{ route('proveedores.show', $cliente->empresa->proveedor->id) }}" class="enlace">también es proveedor</a>@else también es proveedor @endcan
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('usar', 'clientes.edit')
                <a href="{{ route('clientes.edit', $cliente->id) }}" class="btn btn-primario">Editar</a>
            @endcan
            @can('usar', 'clientes.destroy')
                <form method="POST" action="{{ route('clientes.destroy', $cliente->id) }}"
                      onsubmit="return confirm('¿Enviar este cliente a la papelera?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Eliminar</button>
                </form>
            @endcan
        </div>
    </div>

    @error('cliente')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @php
        $datos = $cliente->persona
            ? [
                'DNI' => $cliente->persona->dni,
                'RTN' => $cliente->persona->rtn,
                'Nombres' => $cliente->persona->nombres,
                'Apellidos' => $cliente->persona->apellidos,
                'Fecha de nacimiento' => $cliente->persona->fecha_nacimiento?->format('d/m/Y') ?? '—',
                'Sexo' => ['M' => 'Masculino', 'F' => 'Femenino'][$cliente->persona->sexo] ?? null,
                'Correo' => $cliente->persona->correo,
            ]
            : [
                'Razón social' => $cliente->empresa?->razon_social,
                'RTN' => $cliente->empresa?->rtn,
                'Correo' => $cliente->empresa?->correo,
                'Dirección' => $cliente->empresa?->direccion,
            ];
        $datos['Registrado'] = $cliente->registradoPor();
        $datos['Última edición'] = $cliente->editadoPor();
    @endphp

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2">
        @foreach ($datos as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor ?? '—' }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Teléfonos</h2>
        <p>{{ implode(', ', $cliente->numerosTelefono()) ?: 'Sin teléfonos registrados.' }}</p>
        <p class="mt-1 text-sm text-tinta-suave">Se cambian desde «Editar».</p>
    </section>

    <section class="mt-6 tarjeta">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-medium">Direcciones de entrega</h2>
            @can('usar', 'direcciones.create')
                <a href="{{ route('direcciones.create', ['cliente_id' => $cliente->id]) }}" class="btn btn-secundario">+ Agregar dirección</a>
            @endcan
        </div>
        @error('direccion')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
        @forelse ($cliente->direcciones as $direccion)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 py-2">
                <p>{{ $direccion->direccion }}, {{ $direccion->ciudad }}@if ($direccion->referencia) <span class="text-tinta-suave">({{ $direccion->referencia }})</span>@endif</p>
                <div class="flex gap-3 text-sm">
                    @can('usar', 'direcciones.edit')
                        <a href="{{ route('direcciones.edit', $direccion->id) }}" class="tabla-accion text-marca">Editar</a>
                    @endcan
                    @can('usar', 'direcciones.destroy')
                        <form method="POST" action="{{ route('direcciones.destroy', $direccion->id) }}"
                              onsubmit="return confirm('¿Enviar esta dirección a la papelera?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="tabla-accion text-red-700">Eliminar</button>
                        </form>
                    @endcan
                </div>
            </div>
        @empty
            <p class="text-tinta-suave">Sin direcciones registradas.</p>
        @endforelse
        @if ($direccionesEliminadas->isNotEmpty() && auth()->user()->can('usar', 'direcciones.restore'))
            <details class="mt-3">
                <summary class="cursor-pointer text-sm text-tinta-suave hover:underline">Direcciones en la papelera ({{ $direccionesEliminadas->count() }})</summary>
                @foreach ($direccionesEliminadas as $eliminada)
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 py-2 text-tinta-suave">
                        <p>{{ $eliminada->direccion }}, {{ $eliminada->ciudad }}</p>
                        <form method="POST" action="{{ route('direcciones.restore', $eliminada->id) }}">
                            @csrf
                            <button type="submit" class="tabla-accion text-marca">Restaurar</button>
                        </form>
                    </div>
                @endforeach
            </details>
        @endif
    </section>

    <a href="{{ route('clientes.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
