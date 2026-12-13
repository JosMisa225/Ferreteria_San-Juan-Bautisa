@extends('layouts.app')

@section('title', $empleado->persona?->nombreCompleto() ?? 'Empleado')

@section('content')
    @error('empleado')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @php
        $persona = $empleado->persona;
        $usuario = $empleado->usuario;
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="titulo">{{ $persona?->nombreCompleto() }}</h1>
            <p class="mt-1 text-sm text-tinta-suave">{{ $empleado->cargo?->nombre }} · DNI <span class="font-mono">{{ $persona?->dni }}</span></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('empleados.edit', $empleado->id) }}" class="btn btn-primario">Editar</a>
            @if ($usuario?->id !== auth()->id())
                <form method="POST" action="{{ route('empleados.destroy', $empleado->id) }}"
                      onsubmit="return confirm('¿Dar de baja a este empleado? Su cuenta perderá el acceso de inmediato.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-peligro">Dar de baja</button>
                </form>
            @endif
        </div>
    </div>

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Fecha de nacimiento' => $persona?->fecha_nacimiento?->format('d/m/Y') ?? '—',
            'Correo personal' => $persona?->correo ?? '—',
            'Sexo' => ['M' => 'Masculino', 'F' => 'Femenino'][$persona?->sexo] ?? 'Sin especificar',
            'Fecha de contratación' => $empleado->fecha_contratacion?->format('d/m/Y'),
            'Registrado' => $empleado->registradoPor(),
            'Última edición' => $empleado->editadoPor() ?? '—',
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Cuenta de acceso</h2>
        @if ($usuario)
            <dl class="grid gap-x-6 gap-y-3 sm:grid-cols-3">
                <div><dt class="text-sm text-tinta-suave">Usuario</dt><dd class="font-mono font-medium">{{ $usuario->name }}</dd></div>
                <div><dt class="text-sm text-tinta-suave">Correo de acceso</dt><dd class="font-medium">{{ $usuario->email }}</dd></div>
                <div><dt class="text-sm text-tinta-suave">Rol</dt><dd class="font-medium">{{ $usuario->rol?->nombre }}</dd></div>
            </dl>
            @if ($usuario->id === auth()->id())
                <p class="mt-3 text-sm text-tinta-suave">Es su propia cuenta: no puede darse de baja ni quitarse el rol de administrador.</p>
            @endif
        @else
            <p class="text-sm text-tinta-suave">Este empleado no tiene cuenta. Puede crearla desde «Editar».</p>
        @endif
    </section>

    <a href="{{ route('empleados.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
