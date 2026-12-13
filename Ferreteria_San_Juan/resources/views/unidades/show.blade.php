@extends('layouts.app')

@section('title', 'Unidad '.$unidad->nombre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-tinta-suave">Unidad de medida</p>
            <h1 class="titulo">{{ $unidad->nombre }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('unidades.edit', $unidad->id) }}" class="btn btn-primario">Editar</a>
            <form method="POST" action="{{ route('unidades.destroy', $unidad->id) }}"
                  onsubmit="return confirm('¿Enviar la unidad {{ $unidad->nombre }} a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-peligro">Eliminar</button>
            </form>
        </div>
    </div>

    @error('unidad')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-3">
        @foreach ([
            'Abreviatura' => $unidad->abreviatura,
            'Productos' => $unidad->productos_count,
            'Registrada' => $unidad->registradoPor(),
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Productos que se venden en {{ mb_strtolower($unidad->nombre) }}</h2>
        @forelse ($productos as $producto)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-linea py-2 last:border-0">
                <a href="{{ route('productos.show', $producto->id) }}" class="enlace">
                    <span class="font-mono text-sm">{{ $producto->codigo }}</span> · {{ $producto->nombre }}
                </a>
                <span class="font-mono text-sm text-tinta-suave">{{ rtrim(rtrim(number_format((float) $producto->existencia, 2), '0'), '.') }} {{ $unidad->abreviatura }}</span>
            </div>
        @empty
            <p class="text-tinta-suave">Ningún producto se vende en esta unidad todavía.</p>
        @endforelse
        @if ($unidad->productos_count > $productos->count())
            <p class="mt-2 text-sm text-tinta-suave">Se muestran {{ $productos->count() }} de {{ $unidad->productos_count }}.</p>
        @endif
    </section>

    <a href="{{ route('unidades.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
