@props(['despachos'])

@if ($despachos->isNotEmpty())
    <details class="mt-4 rounded-xl border border-slate-200 bg-white p-4">
        <summary class="cursor-pointer font-semibold">Lotes despachados</summary>
        <ul class="mt-3 divide-y divide-slate-100 text-sm">
            @foreach ($despachos as $lote)
                <li class="py-2">{{ $lote->producto }} · {{ abs($lote->cantidad) }} unidades · {{ $lote->codigo ?: 'Sin código' }} · {{ $lote->zona ?? 'Recepción' }}</li>
            @endforeach
        </ul>
    </details>
@endif
