@extends('layouts.app')

@section('title', 'Marca '.$marca->nombre)

@section('content')
    <x-ficha :titulo="$marca->nombre" icono="etiqueta" :volver="route('marcas.index')" subtitulo="Marca">
        <x-slot:acciones>
            <a href="{{ route('marcas.edit', $marca->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            <form method="POST" action="{{ route('marcas.destroy', $marca->id) }}"
                  onsubmit="return confirm('¿Enviar la marca {{ $marca->nombre }} a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
            </form>
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Productos con esta marca" destacado>{{ $marca->productos_count }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Proveedores que la distribuyen">{{ $marca->proveedores->count() }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('marca')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:items-start">
        @include('categorias._productos-lista', ['productos' => $productos, 'total' => $marca->productos_count, 'vacio' => 'Ningún producto usa esta marca.', 'detalle' => fn ($p) => $p->categoria?->nombre])
        <x-ficha-seccion titulo="Distribuida por" icono="empresa">
            @forelse ($marca->proveedores as $proveedor)
                <p class="py-1 text-sm font-medium">{{ $proveedor->empresa?->razon_social }}</p>
            @empty
                <p class="text-sm text-tinta-suave">Ningún proveedor todavía.</p>
            @endforelse
        </x-ficha-seccion>
    </div>

    <x-auditoria :modelo="$marca" />
@endsection
