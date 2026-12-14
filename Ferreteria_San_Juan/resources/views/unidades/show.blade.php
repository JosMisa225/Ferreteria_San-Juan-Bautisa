@extends('layouts.app')

@section('title', 'Unidad '.$unidad->nombre)

@section('content')
    <x-ficha :titulo="$unidad->nombre" icono="balanza" :volver="route('unidades.index')" subtitulo="Unidad de medida">
        <x-slot:acciones>
            <a href="{{ route('unidades.edit', $unidad->id) }}" class="btn btn-primario"><x-icono nombre="lapiz" class="size-4" /> Editar</a>
            <form method="POST" action="{{ route('unidades.destroy', $unidad->id) }}"
                  onsubmit="return confirm('¿Enviar la unidad {{ $unidad->nombre }} a la papelera?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-secundario text-red-700 hover:bg-red-50"><x-icono nombre="papelera" class="size-4" /> Eliminar</button>
            </form>
        </x-slot:acciones>
        <x-slot:cifras>
            <x-ficha-cifra etiqueta="Abreviatura" destacado mono>{{ $unidad->abreviatura }}</x-ficha-cifra>
            <x-ficha-cifra etiqueta="Productos">{{ $unidad->productos_count }}</x-ficha-cifra>
        </x-slot:cifras>
    </x-ficha>

    @error('unidad')
        <div class="aviso-error" role="alert">{{ $message }}</div>
    @enderror

    @include('categorias._productos-lista', ['productos' => $productos, 'total' => $unidad->productos_count, 'vacio' => 'Ningún producto se vende en esta unidad todavía.', 'detalle' => fn ($p) => rtrim(rtrim(number_format((float) $p->existencia, 2), '0'), '.').' '.$unidad->abreviatura.' en existencia'])

    <x-auditoria :modelo="$unidad" />
@endsection
