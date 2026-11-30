@props(['ruta', 'filtros' => [], 'periodo' => false])
@if (app(\App\Services\Modulos::class)->visible('reportes'))
<form method="get" action="{{ $ruta }}" rel="noopener"
    class="inline-flex flex-wrap items-end gap-2" aria-label="Exportar reporte">
    @foreach($filtros as $campo => $valor)
        @if($valor !== null && $valor !== '')<input type="hidden" name="{{ $campo }}" value="{{ $valor }}">@endif
    @endforeach
    @if($periodo)
        @foreach(['desde'=>'Desde', 'hasta'=>'Hasta'] as $campo => $etiqueta)
            <label class="block text-xs font-semibold text-slate-700">{{ $etiqueta }}
                <input type="date" name="{{ $campo }}" class="mt-1 block rounded-lg border-slate-300 px-2 py-1.5 text-sm">
            </label>
        @endforeach
    @endif
    <div class="flex flex-wrap gap-2">
        @foreach(['pdf'=>'PDF', 'xlsx'=>'Excel', 'imprimir'=>'Imprimir'] as $formato => $etiqueta)
            <button name="formato" value="{{ $formato }}" type="submit" @if($formato === 'imprimir') formtarget="_blank" @endif
                class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-100">{{ $etiqueta }}</button>
        @endforeach
    </div>
</form>
@endif
