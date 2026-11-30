<x-admin-layout 
tittle="Transferencias entre Sucursales | Control"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Transferencias',
    ]
]">

    <div class="space-y-6">
        <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                    <i class="fa-solid fa-truck-ramp-box fa-lg"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-800">Transferencias de Stock entre Sedes</h2>
                    <p class="text-xs text-gray-500">Historial y registro de movimientos de inventario entre La Ceja y Senkata.</p>
                </div>
            </div>

            <a href="{{ route('admin.transferencias.create') }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                <i class="fa-solid fa-plus"></i> Nueva Transferencia
            </a>
        </div>

        @php
            $transferencias = \App\Models\Transferencias::with(['AlmacenOrigen', 'AlmacenDestino'])
                ->orderBy('id', 'desc')
                ->paginate(15);
        @endphp

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-gray-600">
                    <thead class="bg-gray-50 text-gray-700 uppercase font-bold text-[10px] border-b border-gray-200">
                        <tr>
                            <th class="py-3 px-4">Fecha</th>
                            <th class="py-3 px-4">Comprobante</th>
                            <th class="py-3 px-4">Origen</th>
                            <th class="py-3 px-4">Destino</th>
                            <th class="py-3 px-4">Observación</th>
                            <th class="py-3 px-4 text-right">Valor Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 font-medium">
                        @forelse($transferencias as $trf)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-3 px-4 whitespace-nowrap text-gray-800">
                                    {{ \Carbon\Carbon::parse($trf->fecha)->format('d/m/Y H:i') }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap font-bold text-blue-600">
                                    {{ $trf->serie }}-{{ $trf->correlativo }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ $trf->AlmacenOrigen ? $trf->AlmacenOrigen->nombre : 'Almacén #'.$trf->almacen_origen_id }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        {{ $trf->AlmacenDestino ? $trf->AlmacenDestino->nombre : 'Almacén #'.$trf->almacen_destino_id }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-500 text-[11px]">
                                    {{ $trf->observacion ?: 'Sin observaciones' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap text-right font-mono font-bold text-gray-800">
                                    Bs. {{ number_format($trf->total, 2) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400 italic">
                                    No hay transferencias registradas todavía. Presione "Nueva Transferencia" para crear una.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transferencias->hasPages())
                <div class="p-4 border-t border-gray-100">
                    {{ $transferencias->links() }}
                </div>
            @endif
        </div>
    </div>

</x-admin-layout>
