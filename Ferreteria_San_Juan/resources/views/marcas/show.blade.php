@extends('layouts.app')

@section('title', 'Marca '.$marca->nombre)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-sm text-tinta-suave">Marca</p>
            <h1 class="titulo">{{ $marca->nombre }}</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('marcas.edit', $marca->id) }}" class="btn btn-primario">Editar</a>
            <form method="POST" action="{{ route('marcas.destroy', $marca->id) }}"
                  onsubmit="return confirm('¿Enviar la marca {{ $marca->nombre }} a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-peligro">Eliminar</button>
            </form>
        </div>
    </div>

    @error('marca')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <dl class="grid gap-x-6 gap-y-3 tarjeta sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Productos con esta marca' => $marca->productos_count,
            'Distribuida por' => $marca->proveedores->map(fn ($p) => $p->empresa?->razon_social)->filter()->join(', ') ?: 'Ningún proveedor todavía',
            'Registrada' => $marca->registradoPor(),
            'Última edición' => $marca->editadoPor() ?? '—',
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
                <span class="text-sm text-tinta-suave">{{ $producto->categoria?->nombre }}</span>
            </div>
        @empty
            <p class="text-tinta-suave">Ningún producto usa esta marca.</p>
        @endforelse
        @if ($marca->productos_count > $productos->count())
            <p class="mt-2 text-sm text-tinta-suave">Se muestran {{ $productos->count() }} de {{ $marca->productos_count }}.</p>
        @endif
    </section>

    <a href="{{ route('marcas.index') }}" class="enlace mt-6 inline-flex min-h-11 items-center">← Volver al listado</a>
@endsection
