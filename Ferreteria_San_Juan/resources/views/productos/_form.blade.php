{{-- Campos compartidos por crear y editar. La existencia no se edita aquí: cambia con movimientos de inventario. --}}
<div class="grid gap-4 sm:grid-cols-2">
    @foreach ([
        ['codigo', 'Código', 30, true],
        ['nombre', 'Nombre', 150, true],
        ['modelo', 'Modelo', 50, false],
        ['medida', 'Medida (ej. 1/2 pulg)', 50, false],
    ] as [$nombre, $etiqueta, $max, $requerido])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="text" maxlength="{{ $max }}" @required($requerido)
                   value="{{ old($nombre, $producto->$nombre) }}" class="campo"
                   @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @foreach ([
        ['categoria_id', 'Categoría', $categorias, true],
        ['marca_id', 'Marca', $marcas, false],
        ['unidad_medida_id', 'Unidad de medida', $unidades, true],
        ['estado_producto_id', 'Estado', $estados, true],
    ] as [$nombre, $etiqueta, $opciones, $requerido])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} @if ($requerido)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
            <select id="{{ $nombre }}" name="{{ $nombre }}" @required($requerido) class="campo"
                    @error($nombre) aria-invalid="true" aria-describedby="{{ $nombre }}-error" @enderror>
                <option value="">{{ $requerido ? 'Seleccione…' : 'Genérico (sin marca)' }}</option>
                @foreach ($opciones as $opcion)
                    <option value="{{ $opcion->id }}" @selected(old($nombre, $producto->$nombre) == $opcion->id)>
                        {{ $opcion->nombre }}{{ isset($opcion->abreviatura) ? " ({$opcion->abreviatura})" : '' }}
                    </option>
                @endforeach
            </select>
            @error($nombre)<p id="{{ $nombre }}-error" class="campo-error">{{ $message }}</p>@enderror
        </div>
    @endforeach

    @foreach ([
        ['precio_venta', 'Precio de venta (L)'],
        ['existencia_minima', 'Existencia mínima'],
    ] as [$nombre, $etiqueta])
        <div>
            <label for="{{ $nombre }}" class="etiqueta">{{ $etiqueta }} <span class="text-red-600" aria-hidden="true">*</span></label>
            <input id="{{ $nombre }}" name="{{ $nombre }}" type="number" step="0.01" min="0" required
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
</div>
