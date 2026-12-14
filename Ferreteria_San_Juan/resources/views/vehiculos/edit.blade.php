@extends('layouts.app')

@section('title', 'Editar vehículo')

@section('content')
    @php
        $colorElegido = old('color', $vehiculo->color);
    @endphp

    <h1 class="titulo mb-1">Editar vehículo</h1>
    <p class="mb-4 text-sm text-tinta-suave">{{ $vehiculo->descripcion() }}</p>

    <form method="POST" action="{{ route('vehiculos.update', $vehiculo->id) }}" class="max-w-4xl space-y-5" novalidate>
        @csrf
        @method('PUT')

        <div class="grid gap-5 md:grid-cols-2 md:items-start">
            {{-- Tipo, marca, modelo y año no cambian en la vida real: solo se muestran. --}}
            <x-seccion titulo="Datos del vehículo" icono="camion" descripcion="Fijos desde que se registró.">
                <dl class="grid grid-cols-2 gap-x-4 gap-y-3">
                    <x-dato etiqueta="Tipo">{{ $vehiculo->modelo?->tipo?->nombre }}</x-dato>
                    <x-dato etiqueta="Año">{{ $vehiculo->anio }}</x-dato>
                    <x-dato etiqueta="Marca">{{ $vehiculo->modelo?->marca?->nombre }}</x-dato>
                    <x-dato etiqueta="Modelo">{{ $vehiculo->modelo?->nombre }}</x-dato>
                </dl>
                <p class="mt-4 flex items-start gap-2 text-xs text-tinta-suave">
                    <x-icono nombre="candado" class="mt-0.5 size-3.5 shrink-0" />
                    Si alguno se registró mal, elimine el vehículo y regístrelo de nuevo.
                </p>
            </x-seccion>

            <x-seccion titulo="Lo que puede cambiar" icono="lapiz" descripcion="Placa nueva o repintado.">
                <div class="space-y-4">
                    <div>
                        <label for="placa" class="etiqueta">Placa <span class="text-red-600" aria-hidden="true">*</span></label>
                        <input id="placa" name="placa" type="text" maxlength="15" required autocomplete="off"
                               value="{{ old('placa', $vehiculo->placa) }}" placeholder="Ej.: HAA1234"
                               class="campo font-mono uppercase placeholder:font-sans placeholder:normal-case"
                               @error('placa') aria-invalid="true" aria-describedby="placa-error" @enderror>
                        @error('placa')<p id="placa-error" class="campo-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="color" class="etiqueta">Color</label>
                        <select id="color" name="color" class="campo"
                                @error('color') aria-invalid="true" aria-describedby="color-error" @enderror>
                            <option value="">Sin especificar</option>
                            @foreach (\App\Models\Vehiculo::COLORES as $color)
                                <option value="{{ $color }}" @selected($colorElegido === $color)>{{ $color }}</option>
                            @endforeach
                            @if ($colorElegido && ! in_array($colorElegido, \App\Models\Vehiculo::COLORES, true))
                                <option value="{{ $colorElegido }}" selected>{{ $colorElegido }} (anterior, elija otro)</option>
                            @endif
                        </select>
                        @error('color')<p id="color-error" class="campo-error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </x-seccion>
        </div>

        <x-form-acciones boton="Guardar cambios" :cancelar="route('vehiculos.show', $vehiculo->id)" />
    </form>
@endsection
