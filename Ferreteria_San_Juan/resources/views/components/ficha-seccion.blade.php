{{--
    Sección de una vista de detalle: título con icono, acción opcional a la derecha
    y el contenido. Props: titulo, icono (opcional), id (para aria-labelledby).
    Ranura: accion. Sin padding en el cuerpo si se pasa :plano="true" (tablas a todo el ancho).
--}}
@props(['titulo', 'icono' => null, 'plano' => false])
@php($id = 'seccion-'.\Illuminate\Support\Str::slug($titulo))
<section {{ $attributes->class(['overflow-hidden rounded-xl border border-linea bg-superficie shadow-superficie']) }} aria-labelledby="{{ $id }}">
    <div class="flex min-h-12 flex-wrap items-center justify-between gap-2 border-b border-linea px-4 py-2 sm:px-5">
        <h2 id="{{ $id }}" class="flex items-center gap-2 text-sm font-semibold tracking-wide text-tinta uppercase">
            @if ($icono)<x-icono :nombre="$icono" class="size-4 text-acero-medio" />@endif
            {{ $titulo }}
        </h2>
        {{ $accion ?? '' }}
    </div>
    <div @class(['p-4 sm:p-5' => ! $plano])>{{ $slot }}</div>
</section>
