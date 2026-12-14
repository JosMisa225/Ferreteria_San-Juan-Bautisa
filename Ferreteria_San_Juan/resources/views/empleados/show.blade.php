{{--
    Ficha de empleado: avatar con iniciales, cargo, estado y actividad
    registrada; datos personales, laborales y de la cuenta. Nunca se muestran
    contraseñas, hashes ni tokens: de la cuenta solo usuario, correo y rol.
--}}
@extends('layouts.app')

@section('title', $empleado->persona?->nombreCompleto() ?? 'Empleado')

@php
    $persona = $empleado->persona;
    $usuario = $empleado->usuario;
    $iniciales = mb_strtoupper(mb_substr($persona?->primer_nombre ?? '', 0, 1).mb_substr($persona?->primer_apellido ?? '', 0, 1));
    // Antigüedad en días, meses o años (la fecha de contratación no tiene hora).
    $antiguedad = match (true) {
        $empleado->fecha_contratacion === null => null,
        $empleado->fecha_contratacion->gte(today()) => 'Contratado hoy',
        default => $empleado->fecha_contratacion->diffForHumans(today(), ['parts' => 2, 'syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]).' en la empresa',
    };
@endphp

@section('content')
    @error('empleado')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <x-ficha :titulo="$persona?->nombreCompleto()" :iniciales="$iniciales" :volver="route('empleados.index')">
        <x-slot:estado>
            <span class="insignia insignia-punto bg-green-50 text-green-800">Activo</span>
            <span class="insignia bg-slate-100 text-slate-700">{{ $empleado->cargo?->nombre }}</span>
            @if ($persona?->cliente)<span class="insignia bg-slate-100 text-slate-700">También es cliente</span>@endif
        </x-slot:estado>
        <x-slot:meta>
            DNI <span class="font-mono">{{ $persona?->dni }}</span>
            @if ($antiguedad) · {{ $antiguedad }} @endif
            @if ($persona?->cliente)
                @can('usar', 'clientes.show') · <a href="{{ route('clientes.show', $persona->cliente->id) }}" class="enlace">Ver como cliente</a>@endcan
            @endif
        </x-slot:meta>
        <x-slot:acciones>
            @if ($persona && ! $persona->cliente)
                <form method="POST" action="{{ route('empleados.cliente', $empleado->id) }}"
                      onsubmit="return confirm('¿Registrar a este empleado también como cliente? Se usarán sus datos y teléfonos.')">
                    @csrf
                    <button type="submit" class="btn btn-secundario"><x-icono nombre="personas" class="size-4" /> Añadir como cliente</button>
                </form>
            @endif
            <a href="{{ route('empleados.edit', $empleado->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            @if ($usuario?->id !== auth()->id())
                <form method="POST" action="{{ route('empleados.destroy', $empleado->id) }}"
                      onsubmit="return confirm('¿Dar de baja a este empleado? Su cuenta perderá el acceso de inmediato.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="baja" class="size-4" /> Dar de baja</button>
                </form>
            @endif
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Ventas">{{ $empleado->ventas_count }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Cotizaciones">{{ $empleado->cotizaciones_count }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Compras recibidas">{{ $empleado->compras_count }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Rutas">{{ $empleado->participaciones_ruta_count }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <x-ficha-seccion titulo="Información personal" icono="usuario">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
                <x-dato etiqueta="DNI" mono>{{ $persona?->dni }}</x-dato>
                <x-dato etiqueta="Sexo">{{ ['M' => 'Masculino', 'F' => 'Femenino'][$persona?->sexo] ?? 'Sin especificar' }}</x-dato>
                <x-dato etiqueta="Nacimiento">{{ $persona?->fecha_nacimiento?->format('d/m/Y') }}</x-dato>
                <x-dato etiqueta="Correo personal" ancho>
                    @if ($persona?->correo)<a href="mailto:{{ $persona->correo }}" class="enlace">{{ $persona->correo }}</a>@endif
                </x-dato>
            </dl>
        </x-ficha-seccion>

        <x-ficha-seccion titulo="Información laboral" icono="empresa">
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
                <x-dato etiqueta="Cargo">{{ $empleado->cargo?->nombre }}</x-dato>
                <x-dato etiqueta="Contratación">{{ $empleado->fecha_contratacion?->format('d/m/Y') }}</x-dato>
                <x-dato etiqueta="Antigüedad" ancho>{{ $antiguedad }}</x-dato>
            </dl>
        </x-ficha-seccion>

        <x-ficha-seccion titulo="Cuenta de usuario" icono="candado">
            @if ($usuario)
                <dl class="space-y-3">
                    <x-dato etiqueta="Usuario" mono>{{ $usuario->name }}</x-dato>
                    <x-dato etiqueta="Correo de acceso">{{ $usuario->email }}</x-dato>
                    <x-dato etiqueta="Rol autorizado">
                        @if ($usuario->rolVigente())
                            <span class="insignia bg-acero text-white">{{ $usuario->rol?->nombre }}</span>
                        @else
                            <span class="insignia bg-slate-100 text-slate-700">Sin acceso</span>
                        @endif
                    </x-dato>
                </dl>
                @if ($usuario->id === auth()->id())
                    <p class="mt-3 border-t border-linea pt-3 text-xs text-tinta-suave">Es su propia cuenta: no puede darse de baja ni quitarse el rol de administrador.</p>
                @endif
            @else
                <p class="text-sm text-tinta-suave">Sin cuenta: no inicia sesión. Se crea desde «Editar» si su cargo tiene acceso.</p>
            @endif
        </x-ficha-seccion>
    </div>

    <x-auditoria :modelo="$empleado" />
@endsection
