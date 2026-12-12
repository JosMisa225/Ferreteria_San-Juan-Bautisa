@extends('layouts.app')

@section('title', 'Nueva venta')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nueva venta</h1>

    @php
        $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
        $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
        // Filas de reserva vacías para trabajar sin JavaScript (las vacías se ignoran).
        $filas = array_merge(array_values(old('detalles', [])), array_fill(0, 3, []));
    @endphp

    <form method="POST" action="{{ route('ventas.store') }}" class="space-y-6 rounded bg-white p-6 shadow"
          data-form-venta data-isv="{{ $isv }}" novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label for="cliente_id" class="mb-1 block text-sm font-medium">Cliente</label>
                <select id="cliente_id" name="cliente_id" class="{{ $campo }} {{ $borde('cliente_id') }}"
                        @error('cliente_id') aria-invalid="true" aria-describedby="cliente_id-error" @enderror>
                    <option value="">Consumidor final</option>
                    @foreach ($clientes as $cliente)
                        <option value="{{ $cliente->id }}" @selected(old('cliente_id') == $cliente->id)>
                            {{ $cliente->nombreMostrar() }} · {{ $cliente->documento() }}
                        </option>
                    @endforeach
                </select>
                @error('cliente_id')<p id="cliente_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="metodo_pago_id" class="mb-1 block text-sm font-medium">Método de pago <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="metodo_pago_id" name="metodo_pago_id" required class="{{ $campo }} {{ $borde('metodo_pago_id') }}"
                        @error('metodo_pago_id') aria-invalid="true" aria-describedby="metodo_pago_id-error" @enderror>
                    @foreach ($metodos as $metodo)
                        <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id') == $metodo->id)>{{ $metodo->nombre }}</option>
                    @endforeach
                </select>
                @error('metodo_pago_id')<p id="metodo_pago_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="mb-2 text-lg font-medium">Productos</legend>
            @error('detalles')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="pb-1">Producto</th>
                            <th scope="col" class="w-36 pb-1 text-right">Cantidad</th>
                            <th scope="col" class="w-28 pb-1 text-right">Precio (L)</th>
                            <th scope="col" class="w-32 pb-1 text-right">Subtotal</th>
                            <th scope="col" class="w-16 pb-1"><span class="sr-only">Quitar</span></th>
                        </tr>
                    </thead>
                    <tbody data-cuerpo-lineas>
                        @foreach ($filas as $i => $linea)
                            @include('ventas._linea', ['i' => $i, 'linea' => $linea])
                        @endforeach
                    </tbody>
                    <tfoot class="font-mono">
                        <tr>
                            <td colspan="3" class="pt-3 text-right font-sans">Subtotal</td>
                            <td class="pt-3 text-right" data-total-subtotal>—</td><td></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right font-sans">ISV ({{ $isv * 100 }} %)</td>
                            <td class="text-right" data-total-impuesto>—</td><td></td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-right font-sans font-medium">Total</td>
                            <td class="text-right text-lg font-semibold" data-total aria-live="polite">—</td><td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <template data-plantilla-linea>
                @include('ventas._linea', ['i' => '__INDICE__', 'linea' => []])
            </template>

            <button type="button" data-agregar-linea class="mt-2 hidden rounded border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">+ Agregar producto</button>
            <p class="mt-1 text-xs text-gray-500">Se cobra el precio de venta vigente más ISV. Las filas sin producto ni cantidad se ignoran. Para vender una cotización, ábrala y use «Convertir en venta».</p>
        </fieldset>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Registrar venta</button>
            <a href="{{ route('ventas.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
