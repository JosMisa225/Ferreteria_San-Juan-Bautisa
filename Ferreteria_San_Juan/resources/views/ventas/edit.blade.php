@extends('layouts.app')

@section('title', 'Editar venta')

@section('content')
    <h1 class="mb-2 text-2xl font-semibold">Editar venta <span class="font-mono text-gray-500">#{{ $venta->id }}</span></h1>
    <p class="mb-6 text-sm text-gray-600">Los productos y montos de una venta no se modifican; si hay un error, anúlela y registre otra. Aquí solo se corrige el método de pago.</p>

    <form method="POST" action="{{ route('ventas.update', $venta->id) }}" class="max-w-md space-y-6 rounded bg-white p-6 shadow" novalidate>
        @csrf
        @method('PUT')
        <div>
            <label for="metodo_pago_id" class="mb-1 block text-sm font-medium">Método de pago <span class="text-red-600" aria-hidden="true">*</span></label>
            <select id="metodo_pago_id" name="metodo_pago_id" required
                    class="w-full rounded border px-3 py-2 {{ $errors->has('metodo_pago_id') ? 'border-red-500' : 'border-gray-300' }}"
                    @error('metodo_pago_id') aria-invalid="true" aria-describedby="metodo_pago_id-error" @enderror>
                @foreach ($metodos as $metodo)
                    <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id', $venta->metodo_pago_id) == $metodo->id)>{{ $metodo->nombre }}</option>
                @endforeach
            </select>
            @error('metodo_pago_id')<p id="metodo_pago_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Guardar cambios</button>
            <a href="{{ route('ventas.show', $venta->id) }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
