@php
    $prefijoFijo ??= false;
    // Proveedores elegidos: los que vuelven con error o los que ya la surten.
    $idsProveedores = old('proveedores', $categoria->exists ? $categoria->proveedores->pluck('id')->all() : []);
    $proveedoresElegidos = \App\Models\Proveedor::with('empresa')->whereIn('id', array_filter((array) $idsProveedores))->get()
        ->sortBy('empresa.razon_social')->map(fn ($p) => ['id' => $p->id, 'texto' => $p->empresa?->razon_social])->values()->all();
@endphp
<x-seccion titulo="Datos de la categoría" icono="carpeta">
<div class="grid max-w-2xl gap-4 sm:grid-cols-[1fr_12rem]">
    <div>
        <label for="nombre" class="etiqueta">Nombre <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="nombre" name="nombre" type="text" maxlength="100" required autofocus autocomplete="off"
               value="{{ old('nombre', $categoria->nombre) }}" placeholder="Ej. Fontanería, Pintura" class="campo"
               @error('nombre') aria-invalid="true" aria-describedby="nombre-error" @enderror>
        @error('nombre')<p id="nombre-error" class="campo-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="prefijo" class="etiqueta">Prefijo del código @unless ($categoria->exists)<span class="font-normal text-tinta-suave">(opcional)</span>@endunless</label>
        <input id="prefijo" name="prefijo" type="text" maxlength="4" autocomplete="off" @readonly($prefijoFijo)
               value="{{ old('prefijo', $categoria->prefijo) }}" placeholder="Ej. FO" class="campo font-mono uppercase"
               aria-describedby="prefijo-ayuda" @error('prefijo') aria-invalid="true" @enderror>
        @error('prefijo')<p class="campo-error">{{ $message }}</p>@enderror
    </div>
    <p id="prefijo-ayuda" class="ayuda sm:col-span-2">
        {{ $prefijoFijo ? 'Fijo: ya hay productos con códigos '.$categoria->prefijo.'-0001…' : 'Para los códigos (FO-0001). Vacío: se toma del nombre.' }}
    </p>
</div>
</x-seccion>

<x-seccion titulo="Proveedores que la surten" icono="empresa">
    <label for="buscar-proveedor" class="etiqueta">Agregar proveedor <span class="font-normal text-tinta-suave">(opcional)</span></label>
    <x-seleccion-multiple name="proveedores" id="buscar-proveedor" :url="route('buscar.proveedores')" :elegidos="$proveedoresElegidos"
                          placeholder="Busque por razón social o RTN" vacio="Ningún proveedor elegido."
                          :error="$errors->first('proveedores') ?: $errors->first('proveedores.*')" />
</x-seccion>
