{{--
    Catálogo de productos del espacio comercial (venta, cotización y pedido):
    tarjetas o lista compacta que se cargan del servidor (GET /buscar/catalogo).
    Al tocar un producto se agrega al formulario o suma 1 si ya está. Enter en la
    búsqueda agrega el producto cuyo código coincide (lector de código de barras).
    Lo maneja resources/js/pos.js. Sin JavaScript se usan los buscadores de cada línea.

    $destino: venta (por defecto), cotizacion o pedido. Las categorías llegan
    por el view composer de AppServiceProvider si el controlador no las pasa.
--}}
@php($destino ??= 'venta')
<section class="hidden overflow-hidden rounded-xl border border-linea bg-superficie shadow-superficie" data-pos data-destino="{{ $destino }}"
         data-url="{{ route('buscar.catalogo') }}" aria-labelledby="pos-titulo">
    <div class="space-y-3 border-b border-linea p-4">
        <div class="flex items-center justify-between gap-3">
            <h2 id="pos-titulo" class="flex items-center gap-2 text-sm font-semibold tracking-wide uppercase"><x-icono nombre="producto" class="size-4 text-acero-medio" /> Catálogo</h2>
            <div class="flex rounded-lg border border-linea-fuerte p-0.5" role="group" aria-label="Ver catálogo como">
                <button type="button" data-pos-vista="cuadricula" aria-pressed="true" class="grid size-9 place-items-center rounded-md text-tinta-suave aria-pressed:bg-acero aria-pressed:text-white" title="Cuadrícula">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg><span class="sr-only">Cuadrícula</span>
                </button>
                <button type="button" data-pos-vista="lista" aria-pressed="false" class="grid size-9 place-items-center rounded-md text-tinta-suave aria-pressed:bg-acero aria-pressed:text-white" title="Lista">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg><span class="sr-only">Lista</span>
                </button>
            </div>
        </div>
        <div class="grid gap-2 sm:grid-cols-[minmax(0,1fr)_10rem]">
            <div>
                <label for="pos-buscar" class="sr-only">Buscar producto o escanear código</label>
                <div class="relative">
                    <x-icono nombre="buscar" class="pointer-events-none absolute top-1/2 left-3 size-4! -translate-y-1/2 text-tinta-suave" />
                    <input id="pos-buscar" type="search" data-pos-buscar maxlength="100" autocomplete="off"
                           placeholder="Buscar o escanear código" class="campo pl-9" aria-describedby="pos-estado">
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
        <p id="pos-estado" class="text-xs text-tinta-suave" data-pos-estado aria-live="polite">Cargando productos…</p>
    </div>
    {{-- Desplazamiento propio en pantallas anchas: el carrito y el total quedan a la vista. --}}
    <div class="p-3 xl:max-h-[calc(100dvh-16rem)] xl:overflow-y-auto" data-pos-desplazable>
        <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 2xl:grid-cols-4" data-pos-lista role="list"></ul>
        <button type="button" class="btn btn-secundario mt-3 hidden w-full" data-pos-mas>Ver más productos</button>
    </div>
</section>
