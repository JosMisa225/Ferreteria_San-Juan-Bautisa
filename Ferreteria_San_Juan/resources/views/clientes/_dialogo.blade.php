{{--
    Diálogo «Nuevo cliente» para usar dentro de otros formularios (ventas,
    cotizaciones, pedidos). Guarda con la misma validación que /clientes
    (respuesta JSON) y deja elegido el cliente en el buscador indicado por el
    botón [data-nuevo-cliente="id-del-buscador"]. Ver resources/js/dialogos.js.
--}}
@can('usar', 'clientes.store')
    @once
        @push('dialogos')
            <dialog data-dialogo-cliente aria-labelledby="dialogo-cliente-titulo"
                    class="m-auto w-[calc(100%-2rem)] max-w-xl rounded-lg p-0 shadow-xl backdrop:bg-slate-900/50">
                <form data-url="{{ route('clientes.store') }}" class="space-y-4 p-5 sm:p-6" novalidate>
                    <div class="flex items-start justify-between gap-3">
                        <h2 id="dialogo-cliente-titulo" class="text-xl font-semibold">Nuevo cliente</h2>
                        <button type="button" data-cerrar class="btn btn-secundario" aria-label="Cerrar">✕</button>
                    </div>

                    <fieldset class="flex flex-wrap gap-4">
                        <legend class="sr-only">Tipo de cliente</legend>
                        <label class="flex min-h-11 items-center gap-2"><input type="radio" name="tipo" value="natural" checked> Persona</label>
                        <label class="flex min-h-11 items-center gap-2"><input type="radio" name="tipo" value="juridico"> Empresa</label>
                    </fieldset>

                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ([
                            ['dni', 'DNI (13 dígitos)', 'natural', 13, 'numeric', 'text'],
                            ['rtn', 'RTN (14 dígitos)', 'juridico', 14, 'numeric', 'text'],
                            ['primer_nombre', 'Primer nombre', 'natural', 50, null, 'text'],
                            ['segundo_nombre', 'Segundo nombre (opcional)', 'natural', 50, null, 'text'],
                            ['primer_apellido', 'Primer apellido', 'natural', 50, null, 'text'],
                            ['segundo_apellido', 'Segundo apellido (opcional)', 'natural', 50, null, 'text'],
                            ['fecha_nacimiento', 'Fecha de nacimiento', 'natural', 10, null, 'date'],
                            ['razon_social', 'Razón social', 'juridico', 150, null, 'text'],
                            ['telefonos[]', 'Teléfono (8 dígitos)', null, 15, 'tel', 'tel'],
                            ['correo', 'Correo (opcional)', null, 150, null, 'email'],
                        ] as [$nombre, $etiqueta, $solo, $max, $modo, $tipoCampo])
                            @php($id = 'nuevo-cliente-'.rtrim($nombre, '[]'))
                            <div @if ($solo) data-solo="{{ $solo }}" @endif @class(['sm:col-span-2' => $nombre === 'razon_social'])>
                                <label for="{{ $id }}" class="etiqueta">{{ $etiqueta }}</label>
                                <input id="{{ $id }}" name="{{ $nombre }}" type="{{ $tipoCampo }}" maxlength="{{ $max }}" class="campo"
                                       @if ($tipoCampo === 'date') max="{{ now()->subYears(\App\Models\Persona::EDAD_MINIMA)->toDateString() }}" @endif
                                       @if ($modo) inputmode="{{ $modo }}" @endif aria-describedby="{{ $id }}-error">
                                <p id="{{ $id }}-error" data-error-de="{{ rtrim($nombre, '[]') }}" class="campo-error" hidden></p>
                            </div>
                        @endforeach
                    </div>

                    <div data-confirmar hidden class="rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900" role="alert">
                        <p data-confirmar-texto></p>
                        <label class="mt-2 flex min-h-11 items-center gap-2 font-medium">
                            <input type="checkbox" data-confirmar-check> Sí, es el mismo
                        </label>
                    </div>
                    <p data-error-general class="aviso-error" role="alert" hidden></p>

                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="btn btn-primario">Guardar cliente</button>
                        <button type="button" data-cerrar class="btn btn-secundario">Cancelar</button>
                    </div>
                </form>
            </dialog>
        @endpush
    @endonce
@endcan
