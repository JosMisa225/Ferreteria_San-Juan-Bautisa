{{--
    Auditoría de un registro (ModelBase: created_by/updated_by), aparte de los datos
    principales y plegada. Prop: modelo. Ranura opcional para datos extra (p. ej. anulación).
--}}
@props(['modelo'])
<details {{ $attributes->class(['group mt-6 rounded-xl border border-linea bg-superficie-2 text-sm']) }}>
    <summary class="flex min-h-11 items-center gap-2 px-4 font-medium text-tinta-suave hover:text-tinta sm:px-5">
        <x-icono nombre="chevron-derecha" class="size-4 transition-transform group-open:rotate-90 motion-reduce:transition-none" />
        Auditoría del registro
    </summary>
    <dl class="grid gap-x-6 gap-y-3 border-t border-linea px-4 py-3 sm:grid-cols-2 sm:px-5 lg:grid-cols-3">
        <x-dato etiqueta="Registrado">{{ $modelo->registradoPor() }}</x-dato>
        <x-dato etiqueta="Última edición">{{ $modelo->editadoPor() }}</x-dato>
        {{ $slot }}
    </dl>
</details>
