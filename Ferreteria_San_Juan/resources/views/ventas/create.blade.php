@extends('layouts.app')

@section('title', 'Nueva venta')

@section('content')
    <h1 class="mb-6 titulo">Nueva venta</h1>

    <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,38rem)] xl:items-start">
    @include('ventas._catalogo')

    @php
        // Una fila vacía al final para seguir agregando (las vacías se ignoran).
        $filas = [...array_values(old('detalles', [])), []];
        $elegidos = app(\App\Queries\BuscadorQuery::class)->productosDeLineas($filas);
    @endphp

    <form method="POST" action="{{ route('ventas.store') }}" class="space-y-6 tarjeta xl:sticky xl:top-4"
          data-form-venta data-isv="{{ $isv }}" novalidate aria-labelledby="ticket-titulo">
        <h2 id="ticket-titulo" class="text-lg font-semibold">Venta actual</h2>
        @csrf

        <div class="grid gap-4 sm:grid-cols-3 xl:grid-cols-1">
            <div class="sm:col-span-2 xl:col-span-1">
                <label for="cliente_id" class="etiqueta">Cliente</label>
                <x-buscador name="cliente_id" id="cliente_id" :url="route('buscar.clientes')" :elegido="app(\App\Queries\BuscadorQuery::class)->clientePorId(old('cliente_id'))" :error="$errors->first('cliente_id')"
                            placeholder="Consumidor final (o busque nombre, DNI, RTN)" />
                @can('usar', 'clientes.store')
                    <button type="button" data-nuevo-cliente="cliente_id" class="enlace mt-1 inline-flex min-h-11 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> Nuevo cliente</button>
                @endcan
            </div>
            <div>
                <label for="metodo_pago_id" class="etiqueta">Método de pago <span class="text-red-600" aria-hidden="true">*</span></label>
                <select id="metodo_pago_id" name="metodo_pago_id" required class="campo"
                        @error('metodo_pago_id') aria-invalid="true" aria-describedby="metodo_pago_id-error" @enderror>
                    @foreach ($metodos as $metodo)
                        <option value="{{ $metodo->id }}" @selected(old('metodo_pago_id') == $metodo->id)>{{ $metodo->nombre }}</option>
                    @endforeach
                </select>
                @error('metodo_pago_id')<p id="metodo_pago_id-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="mb-2 text-lg font-medium">Productos</legend>
            @error('detalles')<p class="mb-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror

            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="text-left text-tinta-suave">
                        <tr>
                            <th scope="col" class="pb-1">Producto</th>
                            <th scope="col" class="w-36 pb-1 pr-2 text-right">Cantidad</th>
                            <th scope="col" class="w-28 pb-1 pr-2 text-right">Precio (L)</th>
                            <th scope="col" class="w-32 pb-1 pr-2 text-right">Subtotal</th>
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

            <button type="button" data-agregar-linea class="btn btn-secundario mt-2 hidden">+ Agregar producto</button>
            <p class="mt-1 text-sm text-tinta-suave">Se cobra el precio de venta vigente más ISV. Las filas sin producto ni cantidad se ignoran. Para vender una cotización, ábrala y use «Convertir en venta».</p>
        </fieldset>

        <div class="flex gap-3">
            <button type="submit" class="btn btn-primario">Registrar venta</button>
            <a href="{{ route('ventas.index') }}" class="btn btn-secundario">Cancelar</a>
        </div>
    </form>
    </div>

    @include('clientes._dialogo')
@endsection
