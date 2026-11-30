<x-admin-layout tittle="Devoluciones y anulaciones" :breadcrumbs="[['name' => ucfirst($tipo), 'href' => route('admin.'.$tipo.'.index')], ['name' => $documento->serie.'-'.$documento->correlativo, 'href' => route('admin.'.$tipo.'.show', $documento)], ['name' => 'Devoluciones y anulaciones']]">
    @php
        $pendientes = $detalle->sum(fn ($linea) => $linea->cantidad - $revertidas->get($linea->id, 0));
        $confirmado = now()->timestamp - (int) session('auth.password_confirmed_at', 0) < 300;
        $parametros = ['tipo' => $tipo, 'id' => $documento->id];
    @endphp
    <div class="space-y-5">
        @include('admin.operaciones.avisos')
        <x-wire-card :title="'Comprobante '.$documento->serie.'-'.$documento->correlativo">
            <p class="mb-3 text-sm font-semibold">{{ $pendientes === 0 ? 'Revertido en su totalidad' : ($reversiones->isEmpty() ? 'Vigente' : 'Con devoluciones parciales') }}</p>
            <form data-confirmacion-sensible method="post" action="{{ route('admin.reversiones.store', $parametros) }}" class="space-y-4">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-100"><tr><th class="p-2">Producto</th><th class="p-2">Original</th><th class="p-2">Revertida</th><th class="p-2">Pendiente</th>@if ($pendientes && $confirmado)<th class="p-2">Devolver</th>@endif</tr></thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($detalle as $linea)
                                @php($saldo = $linea->cantidad - $revertidas->get($linea->id, 0))
                                <tr>
                                    <td class="p-2">{{ $linea->producto?->nombre }}</td><td class="p-2">{{ $linea->cantidad }}</td><td class="p-2">{{ $revertidas->get($linea->id, 0) }}</td><td class="p-2">{{ $saldo }}</td>
                                    @if ($pendientes && $confirmado)
                                        <td class="p-2">
                                            @if ($saldo > 0)
                                                <input aria-label="Devolver cantidad de {{ $linea->producto?->nombre }}" type="number" min="0" max="{{ $saldo }}" name="lineas[{{ $linea->id }}]" value="{{ old('lineas.'.$linea->id) }}" class="w-24 rounded-md border-gray-300">
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($pendientes > 0 && $confirmado)
                    <label class="block text-sm">Motivo
                        <textarea name="motivo" maxlength="500" class="mt-1 block w-full rounded-md border-gray-300" required>{{ old('motivo') }}</textarea>
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button name="operacion" value="devolucion" class="rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white">Registrar devolución</button>
                        @if ($reversiones->isEmpty())
                            <button name="operacion" value="anulacion" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-800" data-confirmar-operacion="¿Anular el comprobante completo? Se revertirá todo el movimiento registrado.">Anular comprobante completo</button>
                        @endif
                    </div>
                @elseif ($pendientes > 0)
                    <a data-confirmacion-sensible class="inline-block rounded-lg bg-blue-800 px-4 py-2 text-sm font-semibold text-white" href="{{ route('admin.reversiones.confirmar', $parametros) }}">Confirmar identidad para continuar</a>
                @endif
            </form>
        </x-wire-card>
        <x-wire-card title="Historial de reversiones">
            <ul class="divide-y divide-gray-200">
                @forelse ($reversiones as $reversion)
                    <li class="flex flex-wrap justify-between gap-3 py-3">
                        <div><strong>{{ $reversion->tipo === 'anulacion' ? 'Anulación' : 'Devolución' }} #{{ $reversion->id }}</strong><p class="text-sm text-gray-700">{{ $reversion->motivo }}</p></div>
                        <span>{{ $reversion->created_at->format('d/m/Y H:i') }} · Bs. {{ number_format($reversion->total, 2) }}</span>
                    </li>
                @empty
                    <li class="py-3 text-gray-600">Sin devoluciones ni anulaciones registradas.</li>
                @endforelse
            </ul>
        </x-wire-card>
    </div>
</x-admin-layout>
