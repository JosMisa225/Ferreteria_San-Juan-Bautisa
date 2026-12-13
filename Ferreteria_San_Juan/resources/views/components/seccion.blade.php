{{--
    Sección de un formulario: un <fieldset> con título, icono y descripción.
    Uso: <x-seccion titulo="Información general" icono="documento" descripcion="…"> campos </x-seccion>
--}}
@props(['titulo', 'icono' => null, 'descripcion' => null])
<fieldset {{ $attributes->class(['tarjeta']) }}>
    <legend class="sr-only">{{ $titulo }}</legend>
    <div class="mb-4 flex items-start gap-3 border-b border-linea pb-3" aria-hidden="true">
        @if ($icono)
            <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-marca-suave text-marca"><x-icono :nombre="$icono" class="size-4" /></span>
        @endif
        <span>
            <span class="seccion-titulo block">{{ $titulo }}</span>
            @if ($descripcion)
                <span class="block text-xs text-tinta-suave">{{ $descripcion }}</span>
            @endif
        </span>
    </div>
    {{ $slot }}
</fieldset>
