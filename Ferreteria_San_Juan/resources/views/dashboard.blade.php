@extends('layouts.app')

@section('title', 'Panel')

@section('content')
    <h1 class="titulo mb-2">Bienvenido, {{ auth()->user()->name }}</h1>
    <p class="text-tinta-suave">Área privada de {{ config('ferreteria.nombre') }}. Los módulos aparecerán aquí.</p>
@endsection
