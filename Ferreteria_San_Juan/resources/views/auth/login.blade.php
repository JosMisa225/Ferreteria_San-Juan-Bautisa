@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
    {{-- Dos columnas: el logo a la izquierda y las credenciales a la derecha. En celular, uno sobre otro. --}}
    <div class="grid min-h-[calc(100dvh-3rem)] place-items-center lg:min-h-[calc(100dvh-4rem)]">
        <div class="grid w-full max-w-4xl overflow-hidden rounded-2xl border border-linea bg-white shadow-xl shadow-acero/10 md:grid-cols-2">
            <div class="flex flex-col items-center justify-center gap-4 border-b border-linea px-6 py-8 md:border-r md:border-b-0 md:py-12">
                <img src="{{ asset('img/logo.webp') }}" alt="{{ config('ferreteria.nombre') }}" width="1254" height="1254"
                     class="h-auto w-44 sm:w-56 md:w-full md:max-w-sm">
                <p class="hidden max-w-xs text-center text-tinta-suave md:block">Ventas, pedidos, inventario y reparto en un solo lugar.</p>
            </div>

            <div class="flex flex-col justify-center bg-acero/3 px-6 py-8 sm:px-10 md:py-12">
                <h1 class="titulo">Iniciar sesión</h1>
                <p class="mt-1 mb-6 text-tinta-suave">Ingrese con su cuenta de empleado.</p>

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4" novalidate>
                    @csrf

                    <div>
                        <label for="email" class="etiqueta">Correo electrónico</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               class="campo"
                               @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                        @error('email')
                            <p id="email-error" class="campo-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="etiqueta">Contraseña</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               class="campo"
                               @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                        @error('password')
                            <p id="password-error" class="campo-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primario w-full">Entrar</button>
                </form>

                <p class="mt-6 text-sm text-tinta-suave">La sesión se cierra al cerrar el navegador.</p>
            </div>
        </div>
    </div>
@endsection
