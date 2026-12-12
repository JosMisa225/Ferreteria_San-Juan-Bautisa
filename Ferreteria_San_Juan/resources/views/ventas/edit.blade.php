@extends('layouts.app')

@section('title', 'Editar venta')

@section('content')
    <h1 class="mb-2 titulo">Editar venta <span class="font-mono text-tinta-suave">#{{ $venta->id }}</span></h1>
    <p class="mb-6 text-sm text-tinta-suave">Los productos y montos de una venta no se modifican; si hay un error, anúlela y registre otra. Aquí solo se corrige el método de pago.</p>

    <form method="POST" action="{{ route('ventas.update', $venta->id) }}" class="max-w-md space-y-6 tarjeta" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="metodo_pago_id" class="etiqueta">Método de pago <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="metodo_pago_id" name="metodo_pago_id" required
                    class="campo"
                    @error('metodo_pago_id') aria-invalid="true" aria-describedby="metodo_pago_id-error" @enderror>
                @foreach ($metodos as $metodo)
                    <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id', $venta->metodo_pago_id) == $metodo->id)>{{ $metodo->nombre }}</option>
                @endforeach
            </select>
            @error('metodo_pago_id')<p id="metodo_pago_id-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Guardar cambios</button>
            <a href="{{ route('ventas.show', $venta->id) }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
@endsection
