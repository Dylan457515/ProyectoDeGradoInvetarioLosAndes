<form method="post" action="{{ route('admin.espacio.ubicar', $sede) }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
    @csrf
    @if ($lote ?? null)
        <input type="hidden" name="lote_id" value="{{ $lote->id }}">
        <input type="hidden" name="producto_id" value="{{ $lote->producto_id }}">
    @else
        <x-wire-native-select label="Producto pendiente de ubicar" name="producto_id" required>
            <option value="">Selecciona un producto</option>
            @foreach ($sinUbicar as $saldo)
                <option value="{{ $saldo->producto_id }}">{{ $saldo->producto }} · {{ $saldo->pendiente }} unidades</option>
            @endforeach
        </x-wire-native-select>
    @endif
    <x-wire-native-select label="Zona de destino" name="zona_id" required>
        <option value="">Selecciona una zona</option>
        @foreach ($zonasActivas as $zona)
            <option value="{{ $zona->id }}">{{ $zona->nombre }} · {{ $zona->capacidad - $zona->ocupadas - $zona->reservadas }} libres</option>
        @endforeach
    </x-wire-native-select>
    <x-wire-input label="Unidades a ubicar" name="cantidad" type="number" min="1" :value="($lote ?? null)?->cantidad" required />
    <x-wire-input label="Unidades por posición" name="unidades_por_posicion" type="number" min="1" :value="($lote ?? null)?->unidades_por_posicion ?? 1" required />
    @if (!($lote ?? null) || !$lote->codigo)
        <x-wire-input label="Código de lote" name="codigo" maxlength="60" />
    @endif
    @if (!($lote ?? null) || !$lote->ingreso)
        <x-wire-input label="Fecha de ingreso" name="ingreso" type="date" :max="now()->toDateString()" required />
    @endif
    @if (!($lote ?? null) || !$lote->vence)
        <x-wire-input label="Vencimiento (si corresponde)" name="vence" type="date" />
    @endif
    @if ($lote ?? null)
        <x-wire-input label="Motivo" name="motivo" maxlength="180" required />
        @if ($lote->bloqueado)
            <label class="flex self-center items-center gap-2 text-sm">
                <input type="checkbox" name="revisado" value="1" class="rounded"> Inspeccionado y apto para salida
            </label>
        @endif
    @endif
    @if ($reservas->isNotEmpty())
        <x-wire-native-select label="Liberar reserva al ubicar (opcional)" name="reserva_id">
            <option value="">Sin reserva</option>
            @foreach ($zonasActivas as $zona)
                @foreach ($reservas->get($zona->id, []) as $reserva)
                    <option value="{{ $reserva->id }}">{{ $zona->nombre }} · {{ $reserva->motivo }}</option>
                @endforeach
            @endforeach
        </x-wire-native-select>
    @endif
    <div class="flex items-end">
        <button class="ajustes-boton ajustes-boton--primario">Confirmar ubicación</button>
    </div>
</form>
