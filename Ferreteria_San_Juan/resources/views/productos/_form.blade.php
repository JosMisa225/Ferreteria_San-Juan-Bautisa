{{--
    Campos compartidos por crear y editar, en tres secciones. La existencia no se edita aquí: cambia con
    compras, ventas y ajustes (Kardex). Al crear, elegir la categoría sugiere el código (HE-0005) con
    resources/js/producto-form.js (solo para mostrarlo): el servidor lo asigna al guardar y no se edita a mano.
--}}
@php
    $nuevo = ! $producto->exists;
    // Atributos de error de un campo: lo marca en rojo y lo une a su mensaje.
    $invalido = fn (string $campo) => $errors->has($campo) ? 'aria-invalid=true aria-describedby='.$campo.'-error' : '';
    $obligatorio = '<span class="text-red-600" aria-hidden="true">*</span>';
@endphp

<div class="grid items-start gap-5 lg:grid-cols-3" data-form-producto data-url-codigo="{{ route('productos.siguiente-codigo') }}"
     data-categoria-original="{{ $producto->categoria_id }}" data-codigo-original="{{ $producto->codigo }}">
    <div class="space-y-5 lg:col-span-2">
        {{-- 1. Información general --}}
        <x-seccion titulo="Información general" icono="documento" descripcion="Cómo se identifica el producto en ventas, compras y cotizaciones.">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="categoria_id" class="etiqueta">Categoría {!! $obligatorio !!}</label>
                    <select id="categoria_id" name="categoria_id" required class="campo" {!! $invalido('categoria_id') !!}>
                        <option value="">Seleccione…</option>
                        @foreach ($categorias as $opcion)
                            <option value="{{ $opcion->id }}" @selected(old('categoria_id', $producto->categoria_id) == $opcion->id)>{{ $opcion->nombre }}</option>
                        @endforeach
                    </select>
                    @error('categoria_id')<p id="categoria_id-error" class="campo-error">{{ $message }}</p>@enderror
                    @can('usar', 'categorias.create')
                        <a href="{{ route('categorias.create') }}" target="_blank" class="enlace mt-1 inline-flex min-h-9 items-center gap-1 text-xs"><x-icono nombre="mas" class="size-3.5" /> ¿No está? Registrar categoría</a>
                    @endcan
                </div>

                {{-- El código no se escribe: sale de la categoría (HE-0005) y lo asigna el servidor al guardar. --}}
                <div>
                    <p class="etiqueta" id="codigo-titulo">Código</p>
                    <p class="campo flex items-center gap-2 bg-superficie-2 font-mono" aria-labelledby="codigo-titulo" aria-describedby="codigo-ayuda">
                        <x-icono nombre="candado" class="size-4 shrink-0 text-tinta-suave" />
                        <span data-codigo-valor>{{ $producto->codigo ?: '—' }}</span>
                    </p>
                    <p id="codigo-ayuda" data-codigo-ayuda class="ayuda" aria-live="polite">
                        {{ $nuevo ? 'Se asigna según la categoría al guardar.' : 'Fijo. Solo cambia si cambia la categoría.' }}
                    </p>
                </div>

                <div class="sm:col-span-2">
                    <label for="nombre" class="etiqueta">Nombre {!! $obligatorio !!}</label>
                    <input id="nombre" name="nombre" type="text" maxlength="150" required value="{{ old('nombre', $producto->nombre) }}"
                           class="campo" placeholder="Ej. Martillo de uña 16 oz" {!! $invalido('nombre') !!}>
                    @error('nombre')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
                </div>

                {{-- Marca opcional (la arena no tiene): se busca como un producto en la venta. Vacía = sin marca. --}}
                <div class="sm:col-span-2">
                    <label for="marca_id" class="etiqueta">Marca <span class="font-normal text-tinta-suave">(opcional)</span></label>
                    <x-buscador name="marca_id" id="marca_id" :url="route('buscar.marcas')" placeholder="Escriba la marca; vacío si no tiene"
                                :elegido="app(\App\Queries\BuscadorQuery::class)->marcaPorId(old('marca_id', $producto->marca_id))"
                                :error="$errors->first('marca_id')" />
                    @can('usar', 'marcas.create')
                        <a href="{{ route('marcas.create') }}" target="_blank" class="enlace mt-1 inline-flex min-h-9 items-center gap-1 text-xs"><x-icono nombre="mas" class="size-3.5" /> ¿No está? Registrar marca</a>
                    @endcan
                </div>

                @foreach ([['modelo', 'Modelo', 'Ej. TX-200'], ['medida', 'Medida', 'Ej. 1/2 pulg']] as [$campo, $texto, $ejemplo])
                    <div>
                        <label for="{{ $campo }}" class="etiqueta">{{ $texto }} <span class="font-normal text-tinta-suave">(opcional)</span></label>
                        <input id="{{ $campo }}" name="{{ $campo }}" type="text" maxlength="50" value="{{ old($campo, $producto->$campo) }}"
                               class="campo" placeholder="{{ $ejemplo }}" {!! $invalido($campo) !!}>
                        @error($campo)<p id="{{ $campo }}-error" class="campo-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach

                <div class="sm:col-span-2">
                    <label for="descripcion" class="etiqueta">Descripción <span class="font-normal text-tinta-suave">(opcional)</span></label>
                    <textarea id="descripcion" name="descripcion" rows="3" maxlength="5000" class="campo"
                              {!! $invalido('descripcion') !!}>{{ old('descripcion', $producto->descripcion) }}</textarea>
                    @error('descripcion')<p id="descripcion-error" class="campo-error">{{ $message }}</p>@enderror
                </div>
            </div>
        </x-seccion>

        {{-- 2. Precio e inventario --}}
        <x-seccion titulo="Precio e inventario" icono="billete" descripcion="Precio con ISV incluido y existencia mínima para el aviso de stock bajo.">
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="precio_venta" class="etiqueta">Precio de venta {!! $obligatorio !!}</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-sm text-tinta-suave" aria-hidden="true">L</span>
                        <input id="precio_venta" name="precio_venta" type="text" inputmode="decimal" data-numero data-positivo required
                               value="{{ old('precio_venta', $producto->precio_venta) }}" class="campo pl-7 text-right tabular-nums"
                               aria-label="Precio de venta en lempiras" {!! $invalido('precio_venta') !!}>
                    </div>
                    @error('precio_venta')<p id="precio_venta-error" class="campo-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="unidad_medida_id" class="etiqueta">Unidad de medida {!! $obligatorio !!}</label>
                    <select id="unidad_medida_id" name="unidad_medida_id" required class="campo" {!! $invalido('unidad_medida_id') !!}>
                        <option value="">Seleccione…</option>
                        @foreach ($unidades as $opcion)
                            <option value="{{ $opcion->id }}" @selected(old('unidad_medida_id', $producto->unidad_medida_id) == $opcion->id)>{{ $opcion->nombre }} ({{ $opcion->abreviatura }})</option>
                        @endforeach
                    </select>
                    @error('unidad_medida_id')<p id="unidad_medida_id-error" class="campo-error">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="existencia_minima" class="etiqueta">Existencia mínima {!! $obligatorio !!}</label>
                    <input id="existencia_minima" name="existencia_minima" type="text" inputmode="decimal" data-numero required
                           value="{{ old('existencia_minima', $producto->existencia_minima ?? 0) }}" class="campo text-right tabular-nums"
                           {!! $invalido('existencia_minima') !!}>
                    @error('existencia_minima')<p id="existencia_minima-error" class="campo-error">{{ $message }}</p>@enderror
                </div>
            </div>

            <p class="mt-4 flex items-start gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-tinta-suave">
                <x-icono nombre="info" class="mt-px size-4 text-acero" />
                @if ($nuevo)
                    La existencia inicia en 0 y cambia con compras, ventas y ajustes de inventario (Kardex).
                @else
                    Existencia actual: <strong class="font-semibold text-tinta">{{ rtrim(rtrim(number_format((float) $producto->existencia, 2), '0'), '.') }}</strong>.
                    Solo cambia con compras, ventas y ajustes de inventario (Kardex).
                @endif
            </p>
        </x-seccion>
    </div>

    {{-- 3. Imagen y estado --}}
    <x-seccion titulo="Imagen y estado" icono="foto" descripcion="La foto se muestra en el punto de venta." class="lg:sticky lg:top-20">
        <div class="space-y-4">
            <div>
                <label for="estado_producto_id" class="etiqueta">Estado {!! $obligatorio !!}</label>
                <select id="estado_producto_id" name="estado_producto_id" required class="campo" {!! $invalido('estado_producto_id') !!}>
                    <option value="">Seleccione…</option>
                    @foreach ($estados as $opcion)
                        <option value="{{ $opcion->id }}" @selected(old('estado_producto_id', $producto->estado_producto_id ?? ($nuevo && $opcion->nombre === 'Activo' ? $opcion->id : null)) == $opcion->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
                @error('estado_producto_id')<p id="estado_producto_id-error" class="campo-error">{{ $message }}</p>@enderror
            </div>

            <div data-imagen-producto>
                <span class="etiqueta" id="imagen-titulo">Foto</span>
                <div class="relative grid aspect-[4/3] w-full place-items-center overflow-hidden rounded-lg border border-dashed border-linea-fuerte bg-slate-50">
                    <img data-vista src="{{ $producto->urlImagen() }}" alt="Vista previa de la foto del producto"
                         class="size-full object-contain transition" @if (! $producto->imagen) hidden @endif>
                    <span data-vacio class="flex flex-col items-center gap-1 px-4 text-center text-sm text-tinta-suave" @if ($producto->imagen) hidden @endif>
                        <x-icono nombre="foto" class="size-8 text-slate-400" /> Sin foto
                    </span>
                </div>

                <label for="imagen" class="btn btn-secundario mt-3 w-full">
                    <x-icono nombre="subir" class="size-4" /> {{ $producto->imagen ? 'Cambiar foto' : 'Elegir foto' }}
                </label>
                <input id="imagen" name="imagen" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
                       aria-describedby="imagen-ayuda @error('imagen') imagen-error @enderror" @error('imagen') aria-invalid="true" @enderror>
                <p data-nombre-archivo class="mt-1 truncate text-xs font-medium text-tinta empty:hidden"></p>
                <p id="imagen-ayuda" class="ayuda">JPG, PNG o WebP de hasta 2 MB.</p>
                <p data-error-imagen role="alert" class="campo-error empty:hidden"></p>
                @error('imagen')<p id="imagen-error" class="campo-error">{{ $message }}</p>@enderror
                @if ($producto->imagen)
                    <label class="mt-2 flex min-h-11 items-center gap-2 text-sm">
                        <input type="checkbox" name="quitar_imagen" value="1" class="size-4 accent-marca" @checked(old('quitar_imagen'))> Quitar la foto
                    </label>
                @endif
            </div>
        </div>
    </x-seccion>
</div>
