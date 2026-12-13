{{-- Diálogo «Nueva dirección» del formulario de pedidos: la guarda para el cliente elegido y la deja seleccionada. --}}
@can('usar', 'direcciones.store')
    @once
        @push('dialogos')
            <dialog data-dialogo-direccion aria-labelledby="dialogo-direccion-titulo"
                    class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-lg p-0 shadow-xl backdrop:bg-slate-900/50">
                <form data-url="{{ route('direcciones.store') }}" class="space-y-4 p-5 sm:p-6" novalidate>
                    <div class="flex items-start justify-between gap-3">
                        <h2 id="dialogo-direccion-titulo" class="text-xl font-semibold">Nueva dirección</h2>
                        <button type="button" data-cerrar class="btn btn-secundario" aria-label="Cerrar">✕</button>
                    </div>
                    <input type="hidden" name="cliente_id">
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ([
                            ['direccion', 'Dirección', 'sm:col-span-2', 255, 'Barrio, colonia, calle, número de casa'],
                            ['ciudad', 'Ciudad', '', 100, ''],
                            ['referencia', 'Referencia (opcional)', 'sm:col-span-3', 255, 'Ej.: frente al parque, portón verde'],
                        ] as [$nombre, $etiqueta, $clase, $max, $ayuda])
                            <div class="{{ $clase }}">
                                <label for="nueva-direccion-{{ $nombre }}" class="etiqueta">{{ $etiqueta }}</label>
                                <input id="nueva-direccion-{{ $nombre }}" name="{{ $nombre }}" type="text" maxlength="{{ $max }}" class="campo"
                                       placeholder="{{ $ayuda }}" @if ($nombre === 'ciudad') value="Choluteca" @endif aria-describedby="nueva-direccion-{{ $nombre }}-error">
                                <p id="nueva-direccion-{{ $nombre }}-error" data-error-de="{{ $nombre }}" class="campo-error" hidden></p>
                            </div>
                        @endforeach
                    </div>
                    <p data-error-general class="aviso-error" role="alert" hidden></p>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="btn btn-primario">Guardar dirección</button>
                        <button type="button" data-cerrar class="btn btn-secundario">Cancelar</button>
                    </div>
                </form>
            </dialog>
        @endpush
    @endonce
@endcan
