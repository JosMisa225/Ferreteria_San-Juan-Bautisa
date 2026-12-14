{{--
    Diálogos «Nueva marca» y «Nueva categoría» del formulario de producto: registran sin salir de la
    página (lo escrito en el producto no se pierde) y dejan elegido lo nuevo (resources/js/dialogos.js).
--}}
@foreach ([
    ['marca', 'marcas.store', 'Nueva marca', 'Ej. Truper', 100],
    ['categoria', 'categorias.store', 'Nueva categoría', 'Ej. Herramientas', 100],
] as [$tipo, $ruta, $titulo, $ejemplo, $max])
    @can('usar', $ruta)
        @push('dialogos')
            <dialog data-dialogo-rapido="{{ $tipo }}" aria-labelledby="dialogo-{{ $tipo }}-titulo"
                    class="m-auto w-[calc(100%-2rem)] max-w-md rounded-xl p-0 shadow-xl backdrop:bg-slate-900/50">
                <form data-url="{{ route($ruta) }}" class="space-y-4 p-5 sm:p-6" novalidate>
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="dialogo-{{ $tipo }}-titulo" class="text-lg font-semibold">{{ $titulo }}</h2>
                        <button type="button" data-cerrar class="btn-icono" aria-label="Cerrar"><x-icono nombre="cerrar" /></button>
                    </div>
                    <div>
                        <label for="dialogo-{{ $tipo }}-nombre" class="etiqueta">Nombre</label>
                        <input id="dialogo-{{ $tipo }}-nombre" name="nombre" type="text" maxlength="{{ $max }}" required class="campo"
                               placeholder="{{ $ejemplo }}" aria-describedby="dialogo-{{ $tipo }}-nombre-error">
                        <p id="dialogo-{{ $tipo }}-nombre-error" data-error-de="nombre" class="campo-error" role="alert" hidden></p>
                    </div>
                    <p data-error-general class="aviso-error" role="alert" hidden></p>
                    <div class="flex justify-end gap-2">
                        <button type="button" data-cerrar class="btn btn-secundario">Cancelar</button>
                        <button type="submit" class="btn btn-primario">Guardar</button>
                    </div>
                </form>
            </dialog>
        @endpush
    @endcan
@endforeach
