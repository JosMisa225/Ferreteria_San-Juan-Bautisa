@extends('layouts.app')

@section('title', 'Categoría '.$categoria->nombre)

@section('content')
    <x-ficha :titulo="$categoria->nombre" icono="carpeta" :volver="route('categorias.index')" subtitulo="Categoría de productos">
        <x-slot:acciones>
            <a href="{{ route('productos.index', ['categoria_id' => $categoria->id]) }}" class="btn btn-secundario"><x-icono nombre="producto" class="size-4" /> Ver sus productos</a>
            <a href="{{ route('categorias.edit', $categoria->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            <form method="POST" action="{{ route('categorias.destroy', $categoria->id) }}"
                  onsubmit="return confirm('¿Enviar la categoría {{ $categoria->nombre }} a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
            </form>
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Productos" destacado>{{ $categoria->productos_count }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Código de sus productos" mono>{{ $categoria->prefijo }}-0001</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Proveedores">{{ $categoria->proveedores->count() }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('categoria')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,20rem)] lg:items-start">
        @include('categorias._productos-lista', ['productos' => $productos, 'total' => $categoria->productos_count, 'vacio' => 'Esta categoría todavía no tiene productos.', 'detalle' => fn ($p) => $p->marca?->nombre ?? 'Sin marca'])
        <x-ficha-seccion titulo="La surten" icono="empresa">
            @forelse ($categoria->proveedores as $proveedor)
                <p class="py-1 text-sm font-medium">{{ $proveedor->empresa?->razon_social }}</p>
            @empty
                <p class="text-sm text-tinta-suave">Ningún proveedor todavía.</p>
            @endforelse
        </x-ficha-seccion>
    </div>

    <x-auditoria :modelo="$categoria" />
@endsection
