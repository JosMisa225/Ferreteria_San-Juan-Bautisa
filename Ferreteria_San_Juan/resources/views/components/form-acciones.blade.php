{{--
    Acciones al pie de un formulario: Cancelar y el botón principal, a la derecha y debajo de los campos,
    sin tarjeta propia (una línea los separa). En el celular ocupan todo el ancho, el principal arriba.
    Props: boton (texto del botón principal), cancelar (URL). Ranura: nota opcional a la izquierda.
--}}
@props(['boton' => 'Guardar', 'cancelar'])
<div {{ $attributes->class(['mt-6 flex flex-col-reverse gap-3 border-t border-linea pt-5 sm:flex-row sm:items-center sm:justify-end']) }}>
    @if ($slot->isNotEmpty())
        <p class="text-xs text-tinta-suave sm:mr-auto">{{ $slot }}</p>
    @endif
    <a href="{{ $cancelar }}" class="btn btn-secundario sm:min-w-28">Cancelar</a>
    <button type="submit" class="btn btn-primario sm:min-w-36">{{ $boton }}</button>
</div>
