@extends('layouts.app')

@section('title', $proveedor->empresa->razon_social)

@section('content')
    @php
        $empresa = $proveedor->empresa;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">{{ $empresa->razon_social }}</h1>
            <p class="mt-1 text-sm text-tinta-suave">
                Proveedor · RTN <span class="font-mono">{{ $empresa->rtn }}</span>
                @if ($empresa->cliente)
                    · <a href="{{ route('clientes.show', $empresa->cliente->id) }}" class="enlace">también es cliente</a>
                @endif
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('proveedores.edit', $proveedor->id) }}" class="btn btn-primario">Editar</a>
            <form method="POST" action="{{ route('proveedores.destroy', $proveedor->id) }}"
                  onsubmit="return confirm('¿Enviar este proveedor a la papelera? Su empresa se conserva.')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-peligro">Eliminar</button>
            </form>
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Correo' => $empresa->correo ?? '—',
            'Dirección' => $empresa->direccion ?? '—',
            'Teléfonos' => $empresa->telefonos->map(fn ($t) => $t->contacto ? $t->numero.' ('.$t->contacto.')' : $t->numero)->join(', ') ?: '—',
            'Surte' => $proveedor->categorias->pluck('nombre')->join(', ') ?: '—',
            'Marcas que distribuye' => $proveedor->marcas->pluck('nombre')->join(', ') ?: '—',
            'Registrado' => $proveedor->registradoPor(),
            'Última edición' => $proveedor->editadoPor() ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <a href="{{ route('proveedores.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
