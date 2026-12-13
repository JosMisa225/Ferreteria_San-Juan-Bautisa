@props(['id', 'titulo', 'accion', 'boton', 'aviso' => null, 'campo' => 'motivo', 'etiqueta' => 'Motivo', 'peligro' => true, 'requerido' => true, 'ocultos' => []])
{{--
    Diálogo que pide un motivo antes de una acción (anular, no recibido…).
    Se abre con un botón [data-abrir-dialogo="{{ $id }}"] (ver resources/js/app.js).
    Es un formulario POST normal: si el motivo no pasa la validación, la página
    vuelve con el error y el diálogo se abre solo.
--}}
@push('dialogos')
    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-titulo" @error($campo) data-abrir-al-cargar @enderror
            class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl p-0 shadow-xl backdrop:bg-slate-900/50">
        <form method="POST" action="{{ $accion }}" class="space-y-4 p-5 sm:p-6" novalidate>
            @csrf
            @foreach ($ocultos as $nombre => $valor)
                <input type="hidden" name="{{ $nombre }}" value="{{ $valor }}">
            @endforeach
            <div class="flex items-start justify-between gap-3">
                <h2 id="{{ $id }}-titulo" class="text-xl font-semibold">{{ $titulo }}</h2>
                <button type="button" data-cerrar class="btn btn-secundario" aria-label="Cerrar">✕</button>
            </div>
            @if ($aviso)
                <p class="text-tinta-suave">{{ $aviso }}</p>
            @endif
            <div>
                <label for="{{ $id }}-{{ $campo }}" class="etiqueta">{{ $etiqueta }} @unless ($requerido)<span class="font-normal text-tinta-suave">(opcional)</span>@endunless</label>
                <textarea id="{{ $id }}-{{ $campo }}" name="{{ $campo }}" rows="3" maxlength="255" @required($requerido) class="campo"
                          @error($campo) aria-invalid="true" aria-describedby="{{ $id }}-{{ $campo }}-error" @enderror>{{ old($campo) }}</textarea>
                @error($campo)<p id="{{ $id }}-{{ $campo }}-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-wrap justify-end gap-2">
                <button type="button" data-cerrar class="btn btn-secundario">Cancelar</button>
                <button type="submit" class="btn {{ $peligro ? 'btn-peligro' : 'btn-primario' }}">{{ $boton }}</button>
            </div>
        </form>
    </dialog>
@endpush
