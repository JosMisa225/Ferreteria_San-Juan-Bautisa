{{--
    Encabezado de una vista de detalle (patrón «ficha»): identificador grande,
    estado, datos clave y acciones. Cada módulo decide qué va en cada ranura,
    así un cliente, una venta y un producto no se ven iguales.

    Props: titulo; subtitulo (opcional); icono (x-icono) o iniciales (avatar);
           volver (URL del listado; pone «← Volver» arriba).
    Ranuras: estado (insignias junto al título), acciones (botones a la derecha),
             cifras (franja inferior con los datos clave: usar x-ficha-cifra).
--}}
@props(['titulo', 'subtitulo' => null, 'icono' => null, 'iniciales' => null, 'volver' => null])

<header {{ $attributes->class(['mb-6 overflow-hidden rounded-xl border border-linea bg-superficie shadow-superficie']) }}>
    @if ($volver)
        <a href="{{ $volver }}" class="no-imprimir flex min-h-10 items-center gap-1.5 border-b border-linea bg-superficie-2 px-4 text-sm font-medium text-tinta-suave hover:text-tinta sm:px-5">
            <x-icono nombre="flecha-izquierda" class="size-4" /> Volver al listado
        </a>
    @endif
    <div class="flex flex-wrap items-start gap-x-4 gap-y-3 p-4 sm:p-5">
        @if ($iniciales || $icono)
            <span class="grid size-12 shrink-0 place-items-center rounded-lg bg-acero text-base font-semibold text-white sm:size-14" aria-hidden="true">
                @if ($iniciales) {{ $iniciales }} @else <x-icono :nombre="$icono" class="size-6" /> @endif
            </span>
        @endif
        <div class="min-w-0 flex-1 basis-60">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h1 class="min-w-0 text-xl font-semibold tracking-tight break-words text-tinta sm:text-2xl">{{ $titulo }}</h1>
                {{ $estado ?? '' }}
            </div>
            @if ($subtitulo || isset($meta))
                <p class="mt-1 text-sm text-tinta-suave">{{ $subtitulo }}{{ $meta ?? '' }}</p>
            @endif
        </div>
        @isset($acciones)
            <div class="no-imprimir flex w-full flex-wrap gap-2 sm:w-auto sm:justify-end">{{ $acciones }}</div>
        @endisset
    </div>
    @isset($cifras)
        <dl class="grid grid-cols-2 divide-linea border-t border-linea bg-superficie-2 sm:flex sm:divide-x">{{ $cifras }}</dl>
    @endisset
</header>
