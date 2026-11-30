<div class="space-y-6">
    <!-- Header y Filtros -->
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                    <i class="fa-solid fa-clipboard-check fa-lg"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-800">Bitácora de Auditoría Dual</h2>
                    <p class="text-xs text-gray-500">Trazabilidad completa de operaciones con registro de valores previos y nuevos en formato JSON.</p>
                </div>
            </div>
            <span class="text-xs font-semibold px-3 py-1 bg-gray-100 text-gray-700 rounded-full border border-gray-200">
                Total eventos: {{ $registros->total() }}
            </span>
        </div>

        <!-- Filtros Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 pt-2">
            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Buscar</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Usuario, IP o módulo..."
                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-700" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Sucursal / Sede</label>
                <select wire:model.live="sucursal_id"
                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-700">
                    <option value="">Todas las sedes</option>
                    @foreach($sucursales as $suc)
                        <option value="{{ $suc->id }}">{{ $suc->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Tipo de Evento</label>
                <select wire:model.live="tipo_evento"
                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-700">
                    <option value="">Todos los eventos</option>
                    <option value="creacion">Creación</option>
                    <option value="actualizacion">Actualización</option>
                    <option value="eliminacion">Eliminación</option>
                    <option value="login">Inicio de Sesión</option>
                    <option value="ajuste_inventario">Ajuste de Inventario</option>
                    <option value="bloqueo">Bloqueo de Seguridad</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 mb-1">Módulo</label>
                <select wire:model.live="modulo"
                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-700">
                    <option value="">Todos los módulos</option>
                    <option value="ventas">Ventas</option>
                    <option value="compras">Compras</option>
                    <option value="inventarios">Inventarios / Kárdex</option>
                    <option value="productos">Productos</option>
                    <option value="parametros">Parámetros Zero-Code</option>
                    <option value="usuarios">Usuarios y Roles</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Tabla de Registros -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600">
                <thead class="bg-gray-50 text-gray-700 uppercase font-bold text-[11px] border-b border-gray-200">
                    <tr>
                        <th class="py-3 px-4">Fecha / Hora</th>
                        <th class="py-3 px-4">Usuario</th>
                        <th class="py-3 px-4">Sede</th>
                        <th class="py-3 px-4">Evento</th>
                        <th class="py-3 px-4">Módulo</th>
                        <th class="py-3 px-4">IP Cliente</th>
                        <th class="py-3 px-4 text-center">Detalle JSON</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 font-medium">
                    @forelse($registros as $reg)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="py-3 px-4 whitespace-nowrap text-gray-800">
                                {{ $reg->created_at->format('d/m/Y H:i:s') }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="font-bold text-gray-800">{{ $reg->user ? $reg->user->name : 'Sistema / Tarea' }}</span>
                                @if($reg->user)
                                    <span class="block text-[10px] text-gray-400">{{ $reg->user->nombre_rol }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                {{ $reg->almacen ? $reg->almacen->nombre : 'Global / Corporativo' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php
                                    $colores = [
                                        'creacion' => 'bg-green-50 text-green-700 border-green-200',
                                        'actualizacion' => 'bg-blue-50 text-blue-700 border-blue-200',
                                        'eliminacion' => 'bg-red-50 text-red-700 border-red-200',
                                        'login' => 'bg-purple-50 text-purple-700 border-purple-200',
                                        'ajuste_inventario' => 'bg-orange-50 text-orange-700 border-orange-200',
                                        'bloqueo' => 'bg-rose-50 text-rose-700 border-rose-200',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $colores[$reg->tipo_evento] ?? 'bg-gray-50 text-gray-700 border-gray-200' }}">
                                    {{ ucfirst(str_replace('_', ' ', $reg->tipo_evento)) }}
                                </span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap font-semibold text-gray-700">
                                {{ ucfirst($reg->modulo_afectado) }}
                                @if($reg->id_registro_afectado)
                                    <span class="text-[10px] text-gray-400">#{{ $reg->id_registro_afectado }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-gray-500 font-mono text-[11px]">
                                {{ $reg->direccion_ip ?? '127.0.0.1' }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-center">
                                <button wire:click="verDetalle({{ $reg->id }})"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-md border border-blue-200 transition">
                                    <i class="fa-solid fa-code"></i> Inspeccionar
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400 italic">
                                No se encontraron eventos de auditoría con los filtros seleccionados.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($registros->hasPages())
            <div class="p-4 border-t border-gray-100">
                {{ $registros->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detalle JSON -->
    @if($mostrarModal && $registroSeleccionado)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full border border-gray-200 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800">
                            Inspección de Registro de Auditoría #{{ $registroSeleccionado->id }}
                        </h3>
                        <p class="text-xs text-gray-500">
                            Módulo: {{ ucfirst($registroSeleccionado->modulo_afectado) }} &bull; Evento: {{ ucfirst($registroSeleccionado->tipo_evento) }}
                        </p>
                    </div>
                    <button wire:click="cerrarModal" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div class="grid grid-cols-2 gap-3 bg-gray-50 p-3 rounded-lg border border-gray-100">
                        <div>
                            <span class="text-gray-400 font-semibold block">Usuario Responsable:</span>
                            <span class="font-bold text-gray-800">{{ $registroSeleccionado->user ? $registroSeleccionado->user->name : 'Sistema' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 font-semibold block">Sucursal:</span>
                            <span class="font-bold text-gray-800">{{ $registroSeleccionado->almacen ? $registroSeleccionado->almacen->nombre : 'Global' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 font-semibold block">Dirección IP:</span>
                            <span class="font-mono text-gray-700">{{ $registroSeleccionado->direccion_ip }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 font-semibold block">Navegador / Cliente:</span>
                            <span class="text-gray-700 truncate block">{{ $registroSeleccionado->agente_usuario ?? 'No disponible' }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Valores Anteriores (JSON)</label>
                            <pre class="bg-gray-900 text-green-400 p-3 rounded-lg text-[11px] font-mono overflow-x-auto h-48">{{ json_encode($registroSeleccionado->valores_anteriores, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: 'null' }}</pre>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Valores Nuevos (JSON)</label>
                            <pre class="bg-gray-900 text-blue-400 p-3 rounded-lg text-[11px] font-mono overflow-x-auto h-48">{{ json_encode($registroSeleccionado->valores_nuevos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: 'null' }}</pre>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 border-t border-gray-200 flex justify-end">
                    <button wire:click="cerrarModal" class="px-4 py-2 bg-gray-800 text-white font-bold text-xs rounded-lg hover:bg-gray-700 transition">
                        Cerrar Inspección
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
