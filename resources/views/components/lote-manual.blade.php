@props(['lotes'])

@if ($lotes !== null)
    <x-wire-native-select label="Lote para la salida" wire:model="lote_id">
        <option value="">Selecciona un lote</option>
        @foreach ($lotes as $lote)
            <option value="{{ $lote->id }}">{{ $lote->codigo ?: 'Lote '.$lote->id }} · {{ $lote->zona ?? 'Sin zona' }} · {{ $lote->cantidad }} disponibles</option>
        @endforeach
    </x-wire-native-select>
@endif
