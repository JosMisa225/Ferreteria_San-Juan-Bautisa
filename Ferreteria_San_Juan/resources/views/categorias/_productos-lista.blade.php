{{--
    Lista corta de productos en la ficha de un catálogo (categoría, marca, unidad).
    Variables: $productos, $total (cuántos tiene en total), $vacio (texto) y $detalle (closure del texto a la derecha).
--}}
<x-ficha-seccion titulo="Productos" icono="producto" plano>
    @if ($productos->isEmpty())
        <p class="p-4 text-sm text-tinta-suave sm:px-5">{{ $vacio }}</p>
    @else
        <ul class="divide-y divide-linea">
            @foreach ($productos as $producto)
                <li>
                    <a href="{{ route('productos.show', $producto->id) }}" class="flex min-h-11 flex-wrap items-center justify-between gap-x-3 px-4 py-2 hover:bg-superficie-2 sm:px-5">
                        <span class="min-w-0"><span class="font-mono text-xs text-tinta-suave">{{ $producto->codigo }}</span> <span class="font-medium">{{ $producto->nombre }}</span></span>
                        <span class="text-sm text-tinta-suave">{{ $detalle($producto) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        @if ($total > $productos->count())
            <p class="border-t border-linea px-4 py-2 text-xs text-tinta-suave sm:px-5">Se muestran {{ $productos->count() }} de {{ $total }}.</p>
        @endif
    @endif
</x-ficha-seccion>
