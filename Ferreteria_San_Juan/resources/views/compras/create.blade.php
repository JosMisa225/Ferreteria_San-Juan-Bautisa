@extends('layouts.app')

@section('title', 'Nueva compra')

@section('content')
    <h1 class="mb-6 text-2xl font-semibold">Nueva compra</h1>

    @php
        $compra = new \App\Models\Compra;
        $campo = 'w-full rounded border px-3 py-2 focus:border-blue-500 focus:outline-none';
        $borde = fn ($nombre) => $errors->has($nombre) ? 'border-red-500' : 'border-gray-300';
        // Filas de reserva vacías para trabajar sin JavaScript (las vacías se ignoran).
        $filas = array_merge(array_values(old('detalles', [])), array_fill(0, 3, []));
    @endphp

    @if ($proveedores->isEmpty())
        <p class="mb-4 rounded border border-amber-300 bg-amber-50 px-4 py-2 text-amber-900">
            No hay proveedores registrados. <a href="{{ route('proveedores.create') }}" class="underline">Registre uno</a> antes de la compra.
        </p>
    @endif

    <form method="POST" action="{{ route('compras.store') }}" class="space-y-6 rounded bg-white p-6 shadow" data-form-compra novalidate>
        @csrf

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="proveedor_id" class="mb-1 block text-sm font-medium">Proveedor <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="proveedor_id" name="proveedor_id" required class="{{ $campo }} {{ $borde('proveedor_id') }}"
                        @error('proveedor_id') aria-invalid="true" aria-describedby="proveedor_id-error" @enderror>
                    <option value="">— Seleccione —</option>
                    @foreach ($proveedores as $proveedor)
                        <option value="{{ $proveedor->id }}" @selected(old('proveedor_id') == $proveedor->id)>
                            {{ $proveedor->empresa->razon_social }} · {{ $proveedor->empresa->rtn }}
                        </option>
                    @endforeach
                </select>
                @error('proveedor_id')<p id="proveedor_id-error" class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            @include('compras._encabezado')
        </div>

        <fieldset>
            <legend class="mb-2 text-lg font-medium">Productos recibidos</legend>
            @error('detalles')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-gray-600">
                        <tr>
                            <th scope="col" class="pb-1">Producto</th>
                            <th scope="col" class="w-36 pb-1 text-right">Cantidad</th>
                            <th scope="col" class="w-36 pb-1 text-right">Costo unitario (L)</th>
                            <th scope="col" class="w-32 pb-1 text-right">Subtotal</th>
                            <th scope="col" class="w-16 pb-1"><span class="sr-only">Quitar</span></th>
                        </tr>
                    </thead>
                    <tbody data-cuerpo-lineas>
                        @foreach ($filas as $i => $linea)
                            @include('compras._linea', ['i' => $i, 'linea' => $linea])
                        @endforeach
                    </tbody>
                    <tfoot class="font-mono">
                        <tr>
                            <td colspan="3" class="pt-3 text-right font-sans font-medium">Total</td>
                            <td class="pt-3 text-right text-lg font-semibold" data-total aria-live="polite">—</td><td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <template data-plantilla-linea>
                @include('compras._linea', ['i' => '__INDICE__', 'linea' => []])
            </template>

            <button type="button" data-agregar-linea class="mt-2 hidden rounded border border-gray-300 px-3 py-1.5 text-sm hover:bg-gray-50">+ Agregar producto</button>
            <p class="mt-1 text-xs text-gray-500">
                Al registrar, la cantidad de cada línea se suma a la existencia del producto. Después solo se podrán corregir la factura, la fecha y la observación.
                Las filas vacías se ignoran.
            </p>
        </fieldset>

        <div class="flex gap-3">
            <button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Registrar compra</button>
            <a href="{{ route('compras.index') }}" class="rounded border border-gray-300 px-4 py-2 hover:bg-gray-50">Cancelar</a>
        </div>
    </form>
@endsection
