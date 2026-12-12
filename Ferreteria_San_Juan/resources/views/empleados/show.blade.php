@extends('layouts.app')

@section('title', $empleado->persona?->nombreCompleto() ?? 'Empleado')

@section('content')
    @error('empleado')
        <div class="mb-4 rounded border border-red-300 bg-red-50 px-4 py-2 text-red-800" role="alert">{{ $message }}</div>
    @enderror

    @php
        $persona = $empleado->persona;
        $usuario = $empleado->usuario;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">{{ $persona?->nombreCompleto() }}</h1>
            <p class="mt-1 text-sm text-gray-600">{{ $empleado->cargo?->nombre }} · DNI <span class="font-mono">{{ $persona?->dni }}</span></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('empleados.edit', $empleado->id) }}" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Editar</a>
            @if ($usuario?->id !== auth()->id())
                <form method="POST" action="{{ route('empleados.destroy', $empleado->id) }}"
                      onsubmit="return confirm('¿Dar de baja a este empleado? Su cuenta perderá el acceso de inmediato.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded border border-red-300 px-4 py-2 text-red-700 hover:bg-red-50">Dar de baja</button>
                </form>
            @endif
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 rounded bg-white p-6 shadow sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Correo personal' => $persona?->correo ?? '—',
            'Sexo' => ['M' => 'Masculino', 'F' => 'Femenino'][$persona?->sexo] ?? 'Sin especificar',
            'Fecha de contratación' => $empleado->fecha_contratacion?->format('d/m/Y'),
            'Registrado' => $empleado->created_at?->format('d/m/Y H:i').' por usuario #'.$empleado->created_by,
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-gray-500">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 rounded bg-white p-6 shadow">
        <h2 class="mb-3 text-lg font-medium">Cuenta de acceso</h2>
        @if ($usuario)
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-3">
                <div><dt class="text-sm text-gray-500">Usuario</dt><dd class="font-mono font-medium">{{ $usuario->name }}</dd></div>
                <div><dt class="text-sm text-gray-500">Correo de acceso</dt><dd class="font-medium">{{ $usuario->email }}</dd></div>
                <div><dt class="text-sm text-gray-500">Rol</dt><dd class="font-medium">{{ $usuario->rol?->nombre }}</dd></div>
            </dl>
            @if ($usuario->id === auth()->id())
                <p class="mt-3 text-xs text-gray-500">Es su propia cuenta: no puede darse de baja ni quitarse el rol de administrador.</p>
            @endif
        @else
            <p class="text-sm text-gray-500">Este empleado no tiene cuenta. Puede crearla desde «Editar».</p>
        @endif
    </section>

    <a href="{{ route('empleados.index') }}" class="mt-6 inline-block text-blue-700 hover:underline">← Volver al listado</a>
@endsection
