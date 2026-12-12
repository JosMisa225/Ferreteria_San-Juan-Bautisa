@extends('layouts.app')

@section('title', 'Panel')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Bienvenido, {{ auth()->user()->name }}</h1>
    <p class="text-gray-600">Área privada de {{ config('app.name') }}. Los módulos aparecerán aquí.</p>
@endsection
