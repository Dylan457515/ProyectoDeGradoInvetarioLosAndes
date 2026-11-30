<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="p-2.5 bg-emerald-50 text-emerald-600 rounded-lg border border-emerald-100">
                <i class="fa-solid fa-vault fa-lg"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-800">Control de Caja y Arqueo Diario</h2>
                <p class="text-xs text-gray-500">Gestione la apertura de turnos, registro de fondo de caja, cuadre de ventas y cierre con cálculo de diferencias.</p>
            </div>
        </div>

        @if($turnoActivo)
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-green-50 text-green-700 border border-green-200">
                <span class="h-2 w-2 rounded-full bg-green-500 animate-pulse"></span> Turno Activo: {{ ucfirst($turnoActivo->turno) }} ({{ $turnoActivo->almacen->nombre }})
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                <i class="fa-solid fa-lock text-[10px]"></i> Sin Caja Abierta
            </span>
        @endif
    </div>

    <div class="rounded-xl border border-gray-200 bg-white p-4">
        <label for="sede-caja" class="block text-sm font-semibold">Almacén de caja</label>
        <select id="sede-caja" wire:model.live="almacen_id" class="mt-1 w-full max-w-xs rounded-md border-gray-300">
            @foreach ($almacenes as $alm)
                <option value="{{ $alm->id }}">{{ $alm->nombre }}</option>
            @endforeach
        </select>
        @error('almacen_id') <p class="mt-1 text-sm text-red-800">{{ $message }}</p> @enderror
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @if(!$turnoActivo)
            <!-- Formulario de Apertura -->
            <div class="md:col-span-1 bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
                <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                    <i class="fa-solid fa-lock-open text-blue-600"></i>
                    <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Apertura de Turno</h3>
                </div>

                <form wire:submit.prevent="abrirTurno" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Jornada / Turno</label>
                        <select wire:model="turno" required
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50 text-gray-800">
                            <option value="manana">Turno Mañana (08:00 - 14:00)</option>
                            <option value="tarde">Turno Tarde (14:00 - 20:00)</option>
                            <option value="completo">Turno Completo Continuo</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Monto Fondo Inicial (Bs.)</label>
                        <input type="number" step="0.01" min="0" wire:model="monto_apertura" required
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50 text-gray-800 font-bold" />
                        <span class="text-[10px] text-gray-400">Efectivo para cambio inicial en caja chica.</span>
                        @error('monto_apertura') <p class="text-red-800">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-key"></i> Abrir Caja Ahora
                    </button>
                </form>
            </div>
        @else
            <!-- Formulario de Cierre y Arqueo -->
            <div class="md:col-span-1 bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
                <div class="flex items-center gap-2 border-b border-gray-100 pb-3">
                    <i class="fa-solid fa-calculator text-emerald-600"></i>
                    <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Cierre y Arqueo de Caja</h3>
                </div>

                <div class="space-y-3 bg-gray-50 p-3.5 rounded-lg border border-gray-100 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Cajero Responsable:</span>
                        <span class="font-bold text-gray-800">{{ $turnoActivo->user->name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Fondo Inicial:</span>
                        <span class="font-bold text-gray-800 font-mono">Bs. {{ number_format($turnoActivo->monto_apertura, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Ventas netas del turno</span>
                        <span class="font-bold text-emerald-600 font-mono">Bs. {{ number_format($ventasTurnoActivo, 2) }}</span>
                    </div>
                    <div class="flex justify-between border-t border-gray-200 pt-2">
                        <span class="font-bold text-gray-700">Monto Esperado en Caja:</span>
                        <span class="font-extrabold text-blue-700 font-mono text-sm">
                            Bs. {{ number_format($turnoActivo->monto_apertura + $ventasTurnoActivo, 2) }}
                        </span>
                    </div>
                </div>

                @if ($puedeCerrarTurno)
                <form wire:submit.prevent="cerrarTurno({{ $turnoActivo->id }})" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Efectivo Físico Contado (Bs.)</label>
                        <input type="number" step="0.01" min="0" wire:model="monto_contado" required
                            placeholder="Ingrese dinero físico en caja..."
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 py-2 px-3 bg-white text-gray-800 font-bold text-sm" />
                        <span class="text-[10px] text-gray-400">Total billetes y monedas contados en gaveta.</span>
                        @error('monto_contado') <p class="text-red-800">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-lock"></i> Cuadrar y Cerrar Turno
                    </button>
                </form>
                @else
                    <p class="text-xs text-gray-700">El cierre corresponde al cajero responsable o a gerencia.</p>
                @endif
            </div>
        @endif

        <!-- Historial de Turnos y Arqueos -->
        <div class="md:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 border-b border-gray-100 flex items-center justify-between">
                    <h3 class="text-xs font-bold text-gray-800 uppercase tracking-wider">Historial de Cierres de Caja</h3>
                    <span class="text-[11px] text-gray-400">Auditoría de cuadres</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-gray-600">
                        <thead class="bg-gray-50 text-gray-700 uppercase font-bold text-[10px] border-b border-gray-200">
                            <tr>
                                <th class="py-2.5 px-3">Apertura</th>
                                <th class="py-2.5 px-3">Cajero / Sede</th>
                                <th class="py-2.5 px-3 text-right">Inicial</th>
                                <th class="py-2.5 px-3 text-right">Esperado</th>
                                <th class="py-2.5 px-3 text-right">Contado</th>
                                <th class="py-2.5 px-3 text-right">Diferencia</th>
                                <th class="py-2.5 px-3 text-center">Estado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 font-medium">
                            @forelse($historialTurnos as $h)
                                <tr class="hover:bg-gray-50">
                                    <td class="py-2.5 px-3 whitespace-nowrap text-gray-800">
                                        {{ $h->abierto_en->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="py-2.5 px-3 whitespace-nowrap">
                                        <span class="font-bold text-gray-800 block">{{ $h->user ? $h->user->name : 'N/A' }}</span>
                                        <span class="text-[10px] text-gray-400">{{ $h->almacen ? $h->almacen->nombre : 'N/A' }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-gray-600">
                                        Bs. {{ number_format($h->monto_apertura, 2) }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-gray-600">
                                        {{ $h->monto_esperado ? 'Bs. ' . number_format($h->monto_esperado, 2) : '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono text-gray-800 font-bold">
                                        {{ $h->monto_contado ? 'Bs. ' . number_format($h->monto_contado, 2) : '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap">
                                        @if($h->estado === 'cerrado')
                                            @if($h->diferencia == 0)
                                                <span class="text-green-600">Bs. 0.00</span>
                                            @elseif($h->diferencia > 0)
                                                <span class="text-blue-600">+Bs. {{ number_format($h->diferencia, 2) }}</span>
                                            @else
                                                <span class="text-red-600">-Bs. {{ number_format(abs($h->diferencia), 2) }}</span>
                                            @endif
                                        @else
                                            <span class="text-gray-400">En curso</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $h->estado === 'abierto' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                                            {{ ucfirst($h->estado) }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-gray-400 italic">
                                        No hay registros históricos de arqueo de caja.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($historialTurnos->hasPages())
                <div class="p-3 border-t border-gray-100">
                    {{ $historialTurnos->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
