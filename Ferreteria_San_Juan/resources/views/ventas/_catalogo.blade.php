{{--
    Catálogo del punto de venta: tarjetas de productos con foto. Al tocar una,
    se agrega a la venta (o suma 1 si ya está). Lo maneja resources/js/pos.js
    con GET /buscar/catalogo. Sin JavaScript, la venta se arma con los
    buscadores de cada línea.
--}}
<section class="tarjeta hidden space-y-4" data-pos data-url="{{ route('buscar.catalogo') }}" aria-labelledby="catalogo-titulo">
    <h2 id="catalogo-titulo" class="text-lg font-semibold">Productos</h2>
    <div class="grid gap-3 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <label for="pos-buscar" class="sr-only">Buscar producto</label>
            <div class="relative">
                <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4! -translate-y-1/2 text-tinta-suave" />
                <input id="pos-buscar" type="search" data-pos-buscar maxlength="100" autocomplete="off"
                       placeholder="Código, nombre, marca o modelo" class="campo pl-9">
            </div>
        </div>
        <div>
            <label for="pos-categoria" class="sr-only">Categoría</label>
            <select id="pos-categoria" data-pos-categoria class="campo">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="text-sm text-tinta-suave" data-pos-estado aria-live="polite">Cargando productos…</p>
    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 2xl:grid-cols-4" data-pos-lista role="list"></ul>
    <button type="button" class="btn btn-secundario hidden w-full" data-pos-mas>Ver más productos</button>
</section>
