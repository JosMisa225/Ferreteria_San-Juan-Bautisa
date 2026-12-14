{{--
    Espacio de trabajo comercial compartido por POS, cotizaciones y pedidos:
    catálogo a la izquierda (con su propio desplazamiento) y el documento a la
    derecha, con el resumen y las acciones fijos abajo mientras se agregan líneas.
    Va DENTRO del <form>, así el catálogo encuentra su formulario.

    Ranuras: catalogo (opcional: sin él el documento ocupa todo el ancho),
             default (líneas del documento), pie (resumen financiero y botones).
    Prop: titulo del documento (p. ej. «Venta actual»).
    Con catálogo, el documento mide al menos lo mismo que el catálogo: el resumen
    queda alineado con el fondo del catálogo, sin un hueco en blanco debajo.
--}}
@props(['titulo' => 'Productos'])
<div @class(['grid gap-5', 'xl:items-start' => ! isset($catalogo), 'xl:items-stretch xl:grid-cols-[minmax(0,1fr)_minmax(0,36rem)] 2xl:grid-cols-[minmax(0,1fr)_minmax(0,40rem)]' => isset($catalogo)])>
    @isset($catalogo)
        <div class="min-w-0 xl:sticky xl:self-start xl:top-[calc(var(--spacing-barra)+1rem)]">{{ $catalogo }}</div>
    @endisset
    {{-- Sin overflow-hidden: rompería el pie fijo (sticky). --}}
    <section class="flex min-w-0 flex-col rounded-xl border border-linea bg-superficie shadow-superficie" aria-labelledby="documento-titulo">
        <h2 id="documento-titulo" class="flex min-h-12 items-center gap-2 border-b border-linea px-4 text-sm font-semibold tracking-wide uppercase">
            <x-icono nombre="venta" class="size-4 text-acero-medio" /> {{ $titulo }}
        </h2>
        <div class="flex-1 p-4">{{ $slot }}</div>
        @isset($pie)
            <div class="sticky bottom-0 z-10 rounded-b-xl border-t border-linea bg-superficie-2/95 p-4 backdrop-blur">{{ $pie }}</div>
        @endisset
    </section>
</div>
