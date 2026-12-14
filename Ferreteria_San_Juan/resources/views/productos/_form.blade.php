{{--
    Campos compartidos por crear y editar, en tres secciones. La existencia no se edita aquí: cambia con
    compras, ventas y ajustes (Kardex). Al crear, elegir la categoría sugiere el código (HE-0005) con
    resources/js/producto-form.js (solo para mostrarlo): el servidor lo asigna al guardar y no se edita a mano.
    Todo producto nace Activo: el estado solo se elige al editar. La foto se cambia por otra, no se quita.
    Marca y categoría nuevas se registran en un diálogo (productos/_dialogos) sin salir del formulario.
--}}
@php
    $nuevo = ! $producto->exists;
    // Atributos de error de un campo: lo marca en rojo y lo une a su mensaje.
    $invalido = fn (string $campo) => $errors->has($campo) ? 'aria-invalid=true aria-describedby='.$campo.'-error' : '';
    $obligatorio = '<span class="text-red-600" aria-hidden="true">*</span>';
@endphp

@include('productos._dialogos')

<div class="grid items-start gap-5 lg:grid-cols-3" data-form-producto data-url-codigo="{{ route('productos.siguiente-codigo') }}"
     data-categoria-original="{{ $producto->categoria_id }}" data-codigo-original="{{ $producto->codigo }}">
    <div class="space-y-5 lg:col-span-2">
        {{-- 1. Información general --}}
        <x-seccion titulo="Información general" icono="documento">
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
                    @can('usar', 'categorias.store')
                        <button type="button" data-nuevo="categoria" data-destino="categoria_id" class="enlace mt-1 inline-flex min-h-9 cursor-pointer items-center gap-1 text-xs"><x-icono nombre="mas" class="size-3.5" /> Nueva categoría</button>
                    @endcan
                </div>

                {{-- El código no se escribe: sale de la categoría (HE-0005) y lo asigna el servidor al guardar. --}}
                <div>
                    <p class="etiqueta" id="codigo-titulo">Código</p>
                    <p class="campo flex items-center gap-2 bg-superficie-2 font-mono" aria-labelledby="codigo-titulo" aria-describedby="codigo-ayuda">
                        <x-icono nombre="candado" class="size-4 shrink-0 text-tinta-suave" />
                        <span data-codigo-valor>{{ $producto->codigo ?: '—' }}</span>
                    </p>
                    <p id="codigo-ayuda" data-codigo-ayuda class="ayuda" aria-live="polite"></p>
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
                    @can('usar', 'marcas.store')
                        <button type="button" data-nuevo="marca" data-destino="marca_id" class="enlace mt-1 inline-flex min-h-9 cursor-pointer items-center gap-1 text-xs"><x-icono nombre="mas" class="size-3.5" /> Nueva marca</button>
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
        <x-seccion titulo="Precio e inventario" icono="billete" descripcion="Precio con ISV incluido.">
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

        </x-seccion>
    </div>

    {{-- 3. Imagen y estado --}}
    <x-seccion :titulo="$nuevo ? 'Foto' : 'Foto y estado'" icono="foto" class="lg:sticky lg:top-20">
        <div class="space-y-4">
            @unless ($nuevo)
            <div>
                <label for="estado_producto_id" class="etiqueta">Estado {!! $obligatorio !!}</label>
                <select id="estado_producto_id" name="estado_producto_id" required class="campo" {!! $invalido('estado_producto_id') !!}>
                    <option value="">Seleccione…</option>
                    @foreach ($estados as $opcion)
                        <option value="{{ $opcion->id }}" @selected(old('estado_producto_id', $producto->estado_producto_id) == $opcion->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
                @error('estado_producto_id')<p id="estado_producto_id-error" class="campo-error">{{ $message }}</p>@enderror
            </div>
            @endunless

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
            </div>
        </div>
    </x-seccion>
</div>
