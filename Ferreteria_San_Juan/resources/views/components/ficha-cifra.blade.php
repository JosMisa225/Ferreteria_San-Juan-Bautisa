{{-- Dato clave en la franja de x-ficha (total, existencia, fecha…). destacado: más grande y en color. --}}
@props(['etiqueta', 'destacado' => false, 'mono' => false])
<div {{ $attributes->class(['min-w-0 px-4 py-3 sm:flex-1 sm:px-5']) }}>
    <dt class="text-xs font-medium tracking-wide text-tinta-suave uppercase">{{ $etiqueta }}</dt>
    <dd @class([
        'mt-0.5 truncate tabular-nums',
        'font-mono' => $mono,
        'text-xl font-semibold text-tinta sm:text-2xl' => $destacado,
        'font-semibold text-tinta' => ! $destacado,
    ])>{{ $slot }}</dd>
</div>
