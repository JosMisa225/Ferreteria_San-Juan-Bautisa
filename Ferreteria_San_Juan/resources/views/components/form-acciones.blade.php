{{--
    Barra de acciones al pie de un formulario de registro: Cancelar a la
    izquierda del botón principal, alineados a la derecha y separados de los campos.
    Props: boton (texto del botón principal), cancelar (URL). Ranura: nota opcional a la izquierda.
--}}
@props(['boton' => 'Guardar', 'cancelar'])
<div {{ $attributes->class(['mt-5 flex flex-wrap items-center justify-end gap-2 rounded-xl border border-linea bg-superficie p-3 shadow-superficie']) }}>
    @if ($slot->isNotEmpty())
        <p class="mr-auto text-xs text-tinta-suave">{{ $slot }}</p>
    @endif
    <a href="{{ $cancelar }}" class="btn btn-secundario">Cancelar</a>
    <button type="submit" class="btn btn-primario min-w-36">{{ $boton }}</button>
</div>
