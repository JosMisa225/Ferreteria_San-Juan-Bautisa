@extends('layouts.app')

@section('title', 'Iniciar sesión')

@section('content')
    <div class="mx-auto mt-6 max-w-sm overflow-hidden rounded-lg border border-slate-200 bg-white sm:mt-16">
        <div class="franja h-2" aria-hidden="true"></div>
        <div class="p-6">
        <img src="{{ asset('img/logo.webp') }}" alt="{{ config('ferreteria.nombre') }}" width="1254" height="1254" class="mx-auto -my-4 h-auto w-56">
        <h1 class="titulo mb-6 text-center">Iniciar sesión</h1>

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

            <label class="flex min-h-11 items-center gap-2">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-marca"> Recordarme
            </label>

            <button type="submit" class="btn btn-primario w-full">
                Entrar
            </button>
        </form>
        </div>
    </div>
@endsection
