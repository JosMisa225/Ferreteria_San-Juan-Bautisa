{{--
    Registrar una compra (entrada de mercadería): datos del proveedor y del
    documento arriba, y las líneas con su COSTO de adquisición (no el precio de
    venta) en el espacio de trabajo con el total fijo abajo. No se usa el
    catálogo del POS porque propondría precios de venta como costo.
--}}
@extends('layouts.app')

@section('title', 'Nueva compra')

@section('content')
    <h1 class="mb-4 titulo">Nueva compra</h1>

    @php
        $compra = new \App\Models\Compra;
        // Una fila vacía al final para seguir agregando (las vacías se ignoran).
        $filas = [...array_values(old('detalles', [])), []];
        $elegidos = app(\App\Queries\BuscadorQuery::class)->productosDeLineas($filas);
    @endphp

    @if (! \App\Models\Proveedor::exists())
        <p class="aviso-atencion mb-4">
            No hay proveedores registrados. @can('usar', 'proveedores.create')<a href="{{ route('proveedores.create') }}" class="underline">Registre uno</a> antes de la compra.@else Pídale al administrador que registre uno.@endcan
        </p>
    @endif

    <form method="POST" action="{{ route('compras.store') }}" data-form-compra novalidate>
        @csrf

        <section class="mb-5 rounded-xl border border-linea bg-superficie p-4 shadow-superficie" aria-labelledby="datos-compra">
            <h2 id="datos-compra" class="mb-3 flex items-center gap-2 text-sm font-semibold tracking-wide uppercase"><x-icono nombre="empresa" class="size-4 text-acero-medio" /> Proveedor y documento</h2>
            <div class="grid gap-x-4 gap-y-3 md:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1.5fr)]">
                <div class="md:col-span-2 xl:col-span-1">
                    <label for="proveedor_id" class="etiqueta">Proveedor <span class="text-red-600" aria-hidden="true">*</span></label>
                    <x-buscador name="proveedor_id" id="proveedor_id" :url="route('buscar.proveedores')" :elegido="app(\App\Queries\BuscadorQuery::class)->proveedorPorId(old('proveedor_id'))" :error="$errors->first('proveedor_id')" requerido
                                placeholder="Busque por razón social o RTN" />
                </div>
                @include('compras._encabezado')
            </div>
        </section>

        <x-espacio-comercial titulo="Productos recibidos">
            @error('detalles')<p class="mb-2 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
            <div class="-mx-4 overflow-x-auto px-4">
                <table class="min-w-full text-sm">
                    <caption class="sr-only">Productos recibidos y su costo</caption>
                    <thead class="text-left text-xs font-semibold tracking-wide text-tinta-suave uppercase">
                        <tr>
                            <th scope="col" class="pb-2">Producto</th>
                            <th scope="col" class="w-32 pr-2 pb-2 text-right">Cantidad</th>
                            <th scope="col" class="w-36 pr-2 pb-2 text-right">Costo unitario (L)</th>
                            <th scope="col" class="w-32 pr-2 pb-2 text-right">Subtotal</th>
                            <th scope="col" class="w-10 pb-2"><span class="sr-only">Quitar</span></th>
                        </tr>
                    </thead>
                    <tbody data-cuerpo-lineas>
                        @foreach ($filas as $i => $linea)
                            @include('compras._linea', ['i' => $i, 'linea' => $linea])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <template data-plantilla-linea>
                @include('compras._linea', ['i' => '__INDICE__', 'linea' => []])
            </template>
            <button type="button" data-agregar-linea class="btn btn-secundario mt-3 hidden"><x-icono nombre="mas" class="size-4" /> Agregar producto</button>

            <x-slot:pie>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <p class="max-w-xl text-xs text-tinta-suave">
                        El costo unitario es lo que se pagó al proveedor (no el precio de venta). Al registrar, cada cantidad se suma a la existencia;
                        después solo se corrigen la factura, la fecha y la observación. Las filas vacías se ignoran.
                    </p>
                    <dl class="text-right">
                        <dt class="text-sm font-semibold">Costo total de la compra</dt>
                        <dd class="font-mono text-2xl font-semibold tabular-nums" data-total aria-live="polite">—</dd>
                    </dl>
                </div>
                <div class="mt-4 flex flex-wrap justify-end gap-2">
                    <a href="{{ route('compras.index') }}" class="btn btn-secundario">Cancelar</a>
                    <button type="submit" class="btn btn-primario min-w-48">Registrar compra</button>
                </div>
            </x-slot:pie>
        </x-espacio-comercial>
    </form>
@endsection
