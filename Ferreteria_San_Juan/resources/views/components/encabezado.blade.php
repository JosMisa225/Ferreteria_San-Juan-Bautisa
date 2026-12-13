{{--
    Encabezado de página: título, descripción opcional y acciones a la derecha.
    Uso: <x-encabezado titulo="Productos" descripcion="…"> <a class="btn btn-primario">…</a> </x-encabezado>
    El slot «antes» va encima del título (por ejemplo, un enlace para volver).
--}}
@props(['titulo', 'descripcion' => null])
<div {{ $attributes->class(['mb-5 flex flex-wrap items-end justify-between gap-3']) }}>
    <div class="min-w-0">
        {{ $antes ?? '' }}
        <h1 class="titulo">{{ $titulo }}</h1>
        @if ($descripcion)
            <p class="subtitulo">{{ $descripcion }}</p>
        @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
