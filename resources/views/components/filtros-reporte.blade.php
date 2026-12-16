@props(['ruta', 'exportar', 'filtros' => [], 'alcance' => [], 'total', 'buscar' => null])

<div class="mb-4 rounded-xl border border-slate-200 bg-white p-4">
    <x-validation-errors class="mb-2" />
    <form method="get" action="{{ $ruta }}" class="flex flex-wrap items-end gap-3" aria-label="Filtrar lista">
        {{ $slot }}
        @if ($buscar)
            <label class="block text-sm">Buscar
                <input type="search" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" maxlength="100"
                    placeholder="{{ $buscar }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
            </label>
        @endif
        @foreach (['desde' => 'Desde', 'hasta' => 'Hasta'] as $campo => $etiqueta)
            <label class="block text-sm">{{ $etiqueta }}
                <input type="date" name="{{ $campo }}" value="{{ $filtros[$campo] ?? '' }}"
                    class="mt-1 block rounded-lg border-slate-300 text-sm">
            </label>
        @endforeach
        <x-wire-button type="submit" blue label="Aplicar filtros" />
        <a href="{{ $ruta }}" class="px-2 py-2 text-sm font-semibold text-slate-700 hover:underline">Limpiar</a>
    </form>
    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3">
        <p class="text-sm font-semibold text-slate-700">{{ number_format($total, 0, ',', '.') }} {{ $total === 1 ? 'registro coincide' : 'registros coinciden' }}</p>
        <x-exportar-reportes :ruta="$exportar" :filtros="[...$filtros, ...$alcance]" />
    </div>
    @if ($total > 2500 && app(\App\Services\Modulos::class)->visible('reportes'))
        <p class="mt-2 text-sm text-slate-600">Acota los filtros para exportar. PDF e impresión admiten hasta 2.500 registros y Excel hasta 15.000.</p>
    @endif
</div>
