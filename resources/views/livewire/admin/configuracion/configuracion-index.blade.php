<div class="space-y-6">
    <!-- Header Principal -->
    <div class="bg-white p-5 rounded-xl border border-gray-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                <i class="fa-solid fa-sliders fa-lg"></i>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-800">Ajustes y Parámetros del Sistema (Zero-Code)</h2>
                <p class="text-xs text-gray-500">Configure la identidad institucional, políticas comerciales, inventario, alertas y factores de IA sin modificar archivos de código.</p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                <i class="fa-solid fa-circle-check text-[10px]"></i> Base de Datos Dinámica
            </span>
        </div>
    </div>

    <!-- Navegación por Pestañas Intuitivas -->
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="flex flex-wrap border-b border-gray-200 bg-gray-50/50 px-3 pt-2 gap-1">
            <button wire:click="$set('pestanaActiva', 'identidad')"
                class="px-4 py-2.5 text-xs font-bold transition rounded-t-lg flex items-center gap-2 {{ $pestanaActiva === 'identidad' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm -mb-px' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100/60' }}">
                <i class="fa-solid fa-building"></i> Identidad y Marca
            </button>
            <button wire:click="$set('pestanaActiva', 'operacion')"
                class="px-4 py-2.5 text-xs font-bold transition rounded-t-lg flex items-center gap-2 {{ $pestanaActiva === 'operacion' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm -mb-px' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100/60' }}">
                <i class="fa-solid fa-shield-halved"></i> Políticas y Bodega
            </button>
            <button wire:click="$set('pestanaActiva', 'estacionalidad')"
                class="px-4 py-2.5 text-xs font-bold transition rounded-t-lg flex items-center gap-2 {{ $pestanaActiva === 'estacionalidad' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm -mb-px' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100/60' }}">
                <i class="fa-solid fa-brain"></i> Factores Estacionales de El Alto (IA)
            </button>
            <button wire:click="$set('pestanaActiva', 'avanzado')"
                class="px-4 py-2.5 text-xs font-bold transition rounded-t-lg flex items-center gap-2 {{ $pestanaActiva === 'avanzado' ? 'bg-white text-blue-600 border-t-2 border-blue-600 shadow-sm -mb-px' : 'text-gray-500 hover:text-gray-700 hover:bg-gray-100/60' }}">
                <i class="fa-solid fa-code"></i> Parámetros Avanzados
            </button>
        </div>

        <div class="p-6">
            <!-- PESTAÑA 1: IDENTIDAD Y MARCA -->
            @if($pestanaActiva === 'identidad')
                <div class="space-y-6">
                    <!-- Vista previa en tiempo real de la cabecera -->
                    <div class="p-4 bg-gradient-to-r from-gray-50 to-blue-50/30 rounded-xl border border-gray-200">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-gray-500 mb-2">Vista Previa de Marca en Cabecera:</p>
                        <div class="flex items-center gap-3 bg-white p-3 rounded-lg border border-gray-200 shadow-sm max-w-md">
                            <div class="p-2 bg-blue-600 rounded-lg text-white">
                                <i class="fa-solid {{ $configClaves['empresa.icono_clase'] ?? 'fa-cube' }} fa-lg"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-gray-800">{{ $configClaves['empresa.nombre_sistema'] ?? 'Control' }}</h4>
                                <p class="text-[11px] text-gray-500">{{ $configClaves['empresa.lema'] ?? 'Sistema de Gestión e Inventarios' }}</p>
                            </div>
                        </div>
                    </div>

                    <form wire:submit.prevent="guardarGrupoIdentidad" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Nombre del Sistema -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nombre Comercial del Sistema</label>
                                <input type="text" wire:model.defer="configClaves.empresa.nombre_sistema"
                                    placeholder="ej. Control - Comercial Los Andes"
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                                <span class="text-[10px] text-gray-400">Aparece en la barra superior, pestaña del navegador y encabezados.</span>
                            </div>

                            <!-- Lema Institucional -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Lema o Subtítulo Institucional</label>
                                <input type="text" wire:model.defer="configClaves.empresa.lema"
                                    placeholder="ej. Sistema Inteligente de Inventarios y Proyección de Demanda"
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                                <span class="text-[10px] text-gray-400">Subtítulo visible en reportes oficiales y vista de bienvenida.</span>
                            </div>

                            <!-- Selector de Ícono / Logotipo FontAwesome -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Ícono del Logotipo (FontAwesome)</label>
                                <div class="flex items-center gap-2">
                                    <select wire:model.defer="configClaves.empresa.icono_clase"
                                        class="flex-1 text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800">
                                        <option value="fa-cube">Cubo / Módulos (fa-cube)</option>
                                        <option value="fa-boxes-stacked">Cajas / Almacén (fa-boxes-stacked)</option>
                                        <option value="fa-store">Tienda Comercial (fa-store)</option>
                                        <option value="fa-shop">Punto de Venta (fa-shop)</option>
                                        <option value="fa-building">Empresa / Corporativo (fa-building)</option>
                                        <option value="fa-truck-fast">Logística / Distribución (fa-truck-fast)</option>
                                        <option value="fa-chart-line">Gestión Financiera (fa-chart-line)</option>
                                    </select>
                                </div>
                                <span class="text-[10px] text-gray-400">Seleccione el ícono representativo que se mostrará en la barra superior.</span>
                            </div>

                            <!-- Razón Social -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Razón Social Legal</label>
                                <input type="text" wire:model.defer="configClaves.empresa.razon_social"
                                    placeholder="ej. Comercial Los Andes S.R.L."
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                                <span class="text-[10px] text-gray-400">Nombre jurídico utilizado en comprobantes de venta y notas de entrega.</span>
                            </div>

                            <!-- NIT -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Número de Identificación Tributaria (NIT)</label>
                                <input type="text" wire:model.defer="configClaves.empresa.nit"
                                    placeholder="ej. 1020304050"
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                                <span class="text-[10px] text-gray-400">Identificador fiscal para notas de venta e informes comerciales.</span>
                            </div>

                            <!-- Teléfono -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Teléfono Corporativo</label>
                                <input type="text" wire:model.defer="configClaves.empresa.telefono"
                                    placeholder="ej. (+591) 2-284050"
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                                <span class="text-[10px] text-gray-400">Línea telefónica visible para clientes y proveedores.</span>
                            </div>

                            <!-- Dirección -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-700 mb-1">Dirección Central / Casa Matriz</label>
                                <input type="text" wire:model.defer="configClaves.empresa.direccion"
                                    placeholder="ej. Av. 6 de Marzo #123, El Alto - Bolivia"
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800" />
                                <span class="text-[10px] text-gray-400">Ubicación de la sede principal impresa en comprobantes.</span>
                            </div>

                            <!-- Pie de Ticket Térmico -->
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold text-gray-700 mb-1">Pie de Comprobante / Ticket Térmico</label>
                                <textarea wire:model.defer="configClaves.impresion.pie_ticket" rows="2"
                                    placeholder="Texto legal o de agradecimiento que se imprime al final de cada comprobante..."
                                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800"></textarea>
                                <span class="text-[10px] text-gray-400">Mensaje de despedida o normativa tributaria al final del ticket.</span>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex justify-end">
                            <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                                <i class="fa-solid fa-floppy-disk"></i> Guardar Identidad Corporativa
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- PESTAÑA 2: POLÍTICAS Y BODEGA -->
            @if($pestanaActiva === 'operacion')
                <div class="space-y-6">
                    <form wire:submit.prevent="guardarGrupoOperacion" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <!-- Bloqueo de Stock Negativo -->
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/40 space-y-3">
                                <div class="flex items-center gap-2">
                                    <div class="p-2 bg-purple-50 text-purple-600 rounded-lg border border-purple-100">
                                        <i class="fa-solid fa-ban fa-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-800">Control de Existencias en POS</h4>
                                        <p class="text-[11px] text-gray-500">Política de inventario al registrar ventas sin stock disponible.</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Comportamiento ante Stock Agotado:</label>
                                    <select wire:model.defer="configClaves.pos.permitir_negativos"
                                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 py-2 px-3 bg-white text-gray-800 font-medium">
                                        <option value="false">false - Bloquear venta si el stock llega a 0 (Modo Seguro)</option>
                                        <option value="true">true - Permitir stock negativo (Regularización posterior)</option>
                                    </select>
                                </div>
                                <p class="text-[10px] text-gray-400">Recomendado: <strong>Modo Seguro</strong> para evitar descuadres en bodega.</p>
                            </div>

                            <!-- Lead Time de Reposición -->
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/40 space-y-3">
                                <div class="flex items-center gap-2">
                                    <div class="p-2 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                                        <i class="fa-solid fa-truck-ramp-box fa-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-800">Tiempo de Entrega Mayorista (Lead Time)</h4>
                                        <p class="text-[11px] text-gray-500">Días que tarda el distribuidor mayorista en entregar pedidos.</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Días Promedio de Reposición:</label>
                                    <input type="number" min="1" max="60"
                                        wire:model.defer="configClaves.inventario.dias_reposicion_lead_time"
                                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-white text-gray-800 font-bold" />
                                </div>
                                <p class="text-[10px] text-gray-400">Utilizado por la IA para calcular el punto de reorden y stock de seguridad.</p>
                            </div>

                            <!-- Canal de Notificaciones Telegram -->
                            <div class="p-4 rounded-xl border border-gray-200 bg-gray-50/40 space-y-3 md:col-span-2">
                                <div class="flex items-center gap-2">
                                    <div class="p-2 bg-sky-50 text-sky-600 rounded-lg border border-sky-100">
                                        <i class="fa-solid fa-paper-plane fa-sm"></i>
                                    </div>
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-800">Canal de Alertas Gerenciales (Telegram)</h4>
                                        <p class="text-[11px] text-gray-500">Canal o chat para notificaciones instantáneas de desabastecimiento o quiebres de stock.</p>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-gray-700 mb-1">Identificador de Canal o Grupo:</label>
                                    <input type="text"
                                        wire:model.defer="configClaves.notificaciones.chat_id_telegram"
                                        placeholder="ej. @control_alertas_losandes"
                                        class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-sky-500 focus:ring-sky-500 py-2 px-3 bg-white text-gray-800" />
                                </div>
                                <p class="text-[10px] text-gray-400">Las alertas críticas de stock agotado se despachan a este canal.</p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-gray-100 flex justify-end">
                            <button type="submit"
                                class="inline-flex items-center gap-2 px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                                <i class="fa-solid fa-floppy-disk"></i> Guardar Políticas Operativas
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- PESTAÑA 3: FACTORES ESTACIONALES DE EL ALTO -->
            @if($pestanaActiva === 'estacionalidad')
                <div class="space-y-4">
                    <div class="p-4 bg-purple-50/50 rounded-xl border border-purple-100 flex items-start gap-3">
                        <i class="fa-solid fa-lightbulb text-purple-600 mt-0.5"></i>
                        <div>
                            <h4 class="text-xs font-bold text-purple-900">Calibración de la Demanda Local (El Alto)</h4>
                            <p class="text-[11px] text-purple-700">El motor predictivo de FastAPI multiplica las ventas base esperadas por estos coeficientes según el calendario festivo y ferial de El Alto sin requerir entrenamiento manual de modelos.</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($factoresLista as $factor)
                            <div class="p-4 rounded-xl border border-gray-200 bg-white shadow-sm space-y-3">
                                <div class="flex items-start justify-between gap-2 border-b border-gray-100 pb-2">
                                    <div>
                                        <h4 class="text-xs font-bold text-gray-800">{{ $factor->nombre_evento }}</h4>
                                        <p class="text-[11px] text-gray-500 mt-0.5">{{ $factor->descripcion }}</p>
                                    </div>
                                    <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full {{ $factor->estado === 'activo' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                                        {{ $factor->estado }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-3 pt-1">
                                    <div class="flex-1">
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Multiplicador Demanda</label>
                                        <input type="number" step="0.05" min="0.10" max="5.00"
                                            wire:model.defer="factores.{{ $factor->id }}.multiplicador"
                                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-800 font-bold" />
                                    </div>

                                    <div class="w-28">
                                        <label class="block text-[11px] font-semibold text-gray-600 mb-1">Estado</label>
                                        <select wire:model.defer="factores.{{ $factor->id }}.estado"
                                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-2 bg-gray-50 text-gray-800">
                                            <option value="activo">Activo</option>
                                            <option value="inactivo">Inactivo</option>
                                        </select>
                                    </div>

                                    <div class="pt-4">
                                        <button wire:click="guardarFactor({{ $factor->id }})"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200 transition">
                                            <i class="fa-solid fa-check"></i> Calibrar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- PESTAÑA 4: PARÁMETROS AVANZADOS ZERO-CODE -->
            @if($pestanaActiva === 'avanzado')
                <div class="space-y-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xs font-bold text-gray-800">Catálogo General de Claves de Configuración</h3>
                            <p class="text-[11px] text-gray-500">Lista completa de variables dinámicas persistidas en base de datos.</p>
                        </div>
                        <button wire:click="$set('mostrarModalNuevoParametro', true)"
                            class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg shadow-sm transition">
                            <i class="fa-solid fa-plus"></i> Nueva Variable
                        </button>
                    </div>

                    @foreach($grupos as $grupo => $parametros)
                        <div class="rounded-xl border border-gray-200 bg-white p-4 space-y-3">
                            <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                                <span class="px-2 py-0.5 bg-gray-100 rounded text-gray-700 text-[11px] font-bold uppercase tracking-wider">
                                    Grupo: {{ strtoupper($grupo) }}
                                </span>
                                <span class="text-[11px] text-gray-400">{{ count($parametros) }} registros</span>
                            </div>

                            <div class="divide-y divide-gray-100">
                                @foreach($parametros as $param)
                                    <div class="py-2.5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                        <div class="sm:w-1/2">
                                            <p class="text-xs font-bold text-gray-800 font-mono">{{ $param->clave }}</p>
                                            <p class="text-[11px] text-gray-500 mt-0.5">{{ $param->descripcion }}</p>
                                            <span class="inline-block mt-0.5 text-[10px] text-gray-400 font-semibold bg-gray-50 px-1.5 py-0.5 rounded border border-gray-200">
                                                Tipo: {{ $param->tipo_dato }}
                                            </span>
                                        </div>

                                        <div class="w-full sm:w-1/2 flex items-center gap-2">
                                            @if($param->tipo_dato === 'booleano')
                                                <select wire:model.defer="valores.{{ $param->id }}"
                                                    class="flex-1 text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-700 font-medium">
                                                    <option value="true">true (Habilitado)</option>
                                                    <option value="false">false (Deshabilitado)</option>
                                                </select>
                                            @else
                                                <input type="text" wire:model.defer="valores.{{ $param->id }}"
                                                    class="flex-1 text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 bg-gray-50 text-gray-700 font-medium" />
                                            @endif

                                            <button wire:click="guardarParametro({{ $param->id }})"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200 transition whitespace-nowrap">
                                                <i class="fa-solid fa-floppy-disk"></i> Guardar
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Nuevo Parámetro Zero-Code -->
    @if($mostrarModalNuevoParametro)
        <div class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-gray-900/50 backdrop-blur-sm">
            <div class="bg-white rounded-xl shadow-xl max-w-lg w-full border border-gray-200 overflow-hidden">
                <div class="p-4 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-gray-800">Crear Nuevo Parámetro Zero-Code</h3>
                        <p class="text-xs text-gray-500">Agregue una nueva variable dinámica editable desde la interfaz.</p>
                    </div>
                    <button wire:click="$set('mostrarModalNuevoParametro', false)" class="text-gray-400 hover:text-gray-600 text-lg">&times;</button>
                </div>

                <form wire:submit.prevent="crearParametro" class="p-5 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Clave Única (formato modulo.variable)</label>
                        <input type="text" wire:model="nueva_clave" required placeholder="ej. pos.descuento_maximo_permitido"
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50" />
                        @error('nueva_clave') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Tipo de Dato</label>
                            <select wire:model="nuevo_tipo" required
                                class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50">
                                <option value="texto">Texto</option>
                                <option value="numero">Número</option>
                                <option value="booleano">Booleano (true/false)</option>
                                <option value="json">JSON</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-gray-700 mb-1">Grupo</label>
                            <input type="text" wire:model="nuevo_grupo" required placeholder="pos, inventario, alertas..."
                                class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50" />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Valor Inicial</label>
                        <input type="text" wire:model="nuevo_valor" required placeholder="Valor asignado..."
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50" />
                        @error('nuevo_valor') <span class="text-red-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-bold text-gray-700 mb-1">Descripción para el Usuario</label>
                        <textarea wire:model="nueva_descripcion" rows="2" placeholder="Detalle explicativo de la regla..."
                            class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 py-2 px-3 bg-gray-50"></textarea>
                    </div>

                    <div class="pt-3 border-t border-gray-100 flex justify-end gap-2">
                        <button type="button" wire:click="$set('mostrarModalNuevoParametro', false)"
                            class="px-3 py-1.5 bg-gray-100 text-gray-700 font-bold text-xs rounded-lg hover:bg-gray-200 transition">
                            Cancelar
                        </button>
                        <button type="submit"
                            class="px-4 py-1.5 bg-blue-600 text-white font-bold text-xs rounded-lg hover:bg-blue-700 transition">
                            Guardar Parámetro
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
