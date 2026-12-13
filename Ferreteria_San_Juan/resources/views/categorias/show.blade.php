@extends('layouts.app')

@section('title', 'Categoría '.$categoria->nombre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-tinta-suave">Categoría</p>
            <h1 class="titulo">{{ $categoria->nombre }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('productos.index', ['categoria_id' => $categoria->id]) }}" class="btn btn-secundario">Ver sus productos</a>
            <a href="{{ route('categorias.edit', $categoria->id) }}" class="btn btn-primario">Editar</a>
            <form method="POST" action="{{ route('categorias.destroy', $categoria->id) }}"
                  onsubmit="return confirm('¿Enviar la categoría {{ $categoria->nombre }} a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-peligro">Eliminar</button>
            </form>
        </div>
    </div>

    @error('categoria')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Prefijo del código' => $categoria->prefijo.'-0001',
            'Productos' => $categoria->productos_count,
            'La surten' => $categoria->proveedores->map(fn ($p) => $p->empresa?->razon_social)->filter()->join(', ') ?: 'Ningún proveedor todavía',
            'Registrada' => $categoria->registradoPor(),
        ] as $etiqueta => $valor)
            <div>
                <dt class="text-sm text-tinta-suave">{{ $etiqueta }}</dt>
                <dd class="font-medium">{{ $valor }}</dd>
            </div>
        @endforeach
    </dl>

    <section class="mt-6 tarjeta">
        <h2 class="mb-3 text-lg font-medium">Productos</h2>
        @forelse ($productos as $producto)
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-linea py-2 last:border-0">
                <a href="{{ route('productos.show', $producto->id) }}" class="enlace">
                    <span class="font-mono text-sm">{{ $producto->codigo }}</span> · {{ $producto->nombre }}
                </a>
                <span class="text-sm text-tinta-suave">{{ $producto->marca?->nombre ?? 'Sin marca' }}</span>
            </div>
        @empty
            <p class="text-tinta-suave">Esta categoría todavía no tiene productos.</p>
        @endforelse
        @if ($categoria->productos_count > $productos->count())
            <p class="mt-2 text-sm text-tinta-suave">Se muestran {{ $productos->count() }} de {{ $categoria->productos_count }}.</p>
        @endif
    </section>

    <a href="{{ route('categorias.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
