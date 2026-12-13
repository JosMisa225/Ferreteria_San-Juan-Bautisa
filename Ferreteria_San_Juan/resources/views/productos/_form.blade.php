{{--
    Campos compartidos por crear y editar. La existencia no se edita aquí: cambia con movimientos de inventario.
    Al crear, elegir la categoría sugiere el código (HE-0005) con resources/js/producto-form.js; si se deja
    vacío, el servidor asigna el siguiente de la categoría.
--}}
@php($nuevo = ! $producto->exists)
<div class="grid gap-4 sm:grid-cols-2" @if ($nuevo) data-form-producto data-url-codigo="{{ route('productos.siguiente-codigo') }}" @endif>
    @foreach ([
        ['codigo', 'Código', 30, ! $nuevo],
        ['nombre', 'Nombre', 150, true],
        ['modelo', 'Modelo', 50, false],
        ['medida', 'Medida (ej. 1/2 pulg)', 50, false],
    ] as [$nombre, $etiqueta, $max, $requerido])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="text" maxlength="{{ $max }}" @required($requerido)
                   value="{{ old($nombre, $producto->$nombre) }}" @class(['campo', 'font-mono uppercase' => $nombre === 'codigo'])
                   @if ($nombre === 'codigo' && $nuevo) placeholder="Elija la categoría" aria-describedby="codigo-ayuda" @endif
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @if ($nombre === 'codigo' && $nuevo)
                <p id="codigo-ayuda" data-codigo-ayuda class="mt-1 text-xs text-tinta-suave">Se sugiere según la categoría (ej. HE-0005). Puede cambiarlo.</p>
            @endif
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @foreach ([
        ['categoria_id', 'Categoría', $categorias, true],
        ['unidad_medida_id', 'Unidad de medida', $unidades, true],
        ['estado_producto_id', 'Estado', $estados, true],
    ] as [$nombre, $etiqueta, $opciones, $requerido])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <select id="{{ $nombre }}" name="{{ $nombre }}" @required($requerido) class="campo"
                    @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
                <option value="">Seleccione…</option>
                @foreach ($opciones as $opcion)
                    <option value="{{ $opcion->id }}" @selected(old($nombre, $producto->$nombre) == $opcion->id)>
                        {{ $opcion->nombre }}{{ isset($opcion->abreviatura) ? " ({$opcion->abreviatura})" : '' }}
                    </option>
                @endforeach
            </select>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
            @if ($nombre === 'categoria_id')
                @can('usar', 'categorias.create')
                    <a href="{{ route('categorias.create') }}" target="_blank" class="enlace inline-flex min-h-11 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> ¿No está? Registrar categoría</a>
                @endcan
            @endif
        </div>
    @endforeach

    {{-- Marca opcional (la arena no tiene): se busca como un producto en la venta. Vacía = sin marca. --}}
    <div>
        <label for="marca_id" class="etiqueta">Marca <span class="font-normal text-tinta-suave">(opcional)</span></label>
        <x-buscador name="marca_id" id="marca_id" :url="route('buscar.marcas')" placeholder="Escriba la marca; vacío si no tiene"
                    :elegido="app(\App\Queries\BuscadorQuery::class)->marcaPorId(old('marca_id', $producto->marca_id))"
                    :error="$errors->first('marca_id')" />
        @can('usar', 'marcas.create')
            <a href="{{ route('marcas.create') }}" target="_blank" class="enlace inline-flex min-h-11 items-center gap-1 text-sm"><x-icono nombre="mas" class="size-4!" /> ¿No está? Registrar marca</a>
        @endcan
    </div>

    @foreach ([
        ['precio_venta', 'Precio de venta (L)'],
        ['existencia_minima', 'Existencia mínima'],
    ] as [$nombre, $etiqueta])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="text" inputmode="decimal" data-numero @if ($nombre === 'precio_venta') data-positivo @endif required
                   value="{{ old($nombre, $producto->$nombre ?? ($nombre === 'existencia_minima' ? 0 : '')) }}"
                   class="campo"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    <div class="sm:col-span-2">
        <label for="descripcion" class="etiqueta">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="5000" class="campo"
                  @error('descripcion') aria-invalid="true" aria-describedby="descripcion-error" @enderror>{{ old('descripcion', $producto->descripcion) }}</textarea>
        @error('descripcion')<p id="descripcion-error" class="campo-error">{{ $message }}</p>@enderror
    </div>

    <div class="sm:col-span-2 flex flex-wrap items-start gap-4">
        @if ($producto->imagen)
            <img src="{{ $producto->urlImagen() }}" alt="Foto actual de {{ $producto->nombre }}"
                 class="size-24 rounded-md border border-slate-200 object-cover">
        @endif
        <div class="min-w-0 flex-1">
            <label for="imagen" class="etiqueta">{{ $producto->imagen ? 'Cambiar foto' : 'Foto' }}</label>
            <input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp"
                   class="campo file:mr-3 file:rounded file:border-0 file:bg-slate-100 file:px-3 file:py-1"
                   aria-describedby="imagen-ayuda @error('imagen') imagen-error @enderror" @error('imagen') aria-invalid="true" @enderror>
            <p id="imagen-ayuda" class="mt-1 text-xs text-tinta-suave">JPG, PNG o WebP de hasta 2 MB. Se muestra en el punto de venta.</p>
            @error('imagen')<p id="imagen-error" class="campo-error">{{ $message }}</p>@enderror
            @if ($producto->imagen)
                <label class="mt-1 flex min-h-11 items-center gap-2 text-sm">
                    <input type="checkbox" name="quitar_imagen" value="1" class="size-5" @checked(old('quitar_imagen'))> Quitar la foto
                </label>
            @endif
        </div>
    </div>
</div>
