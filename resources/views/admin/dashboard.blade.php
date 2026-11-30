<x-admin-layout 
tittle="Dashboard Inteligente | Control Inventarios"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
    ]
]">

    <!-- Context Banner -->
    <div class="mb-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-white p-4 rounded-xl border border-gray-200 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="p-2.5 bg-blue-50 text-blue-600 rounded-lg border border-blue-100">
                <i class="fa-solid fa-store fa-lg"></i>
            </div>
            <div>
                <h1 class="text-base font-bold text-gray-800">
                    Comercial Los Andes &bull; {{ $sucursalActual ? $sucursalActual->nombre : 'Vista Global Consolidada' }}
                </h1>
                <p class="text-xs text-gray-500">
                    Kárdex Perpetuo por Costo Promedio Ponderado (CPP) y Proyección de Demanda Inteligente
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.inventarios.index') }}" class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg border border-blue-200 transition">
                <i class="fa-solid fa-boxes-stacked"></i> Consultar Stock Actual
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
        <x-wire-card class="bg-blue-50 border-blue-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-blue-600 uppercase">Productos</p>
                    <p class="text-2xl font-black text-blue-900">{{ $stats['productos'] }}</p>
                </div>
                <div class="p-3 bg-blue-500 rounded-full text-white">
                    <i class="fa-solid fa-box fa-xl"></i>
                </div>
            </div>
        </x-wire-card>

        <x-wire-card class="bg-green-50 border-green-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-green-600 uppercase">Categorías</p>
                    <p class="text-2xl font-black text-green-900">{{ $stats['categorias'] }}</p>
                </div>
                <div class="p-3 bg-green-500 rounded-full text-white">
                    <i class="fa-solid fa-list fa-xl"></i>
                </div>
            </div>
        </x-wire-card>

        <x-wire-card class="bg-purple-50 border-purple-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-purple-600 uppercase">Proveedores</p>
                    <p class="text-2xl font-black text-purple-900">{{ $stats['proveedores'] }}</p>
                </div>
                <div class="p-3 bg-purple-500 rounded-full text-white">
                    <i class="fa-solid fa-truck-field fa-xl"></i>
                </div>
            </div>
        </x-wire-card>

        <x-wire-card class="bg-orange-50 border-orange-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-orange-600 uppercase">Compras</p>
                    <p class="text-xl font-black text-orange-900">Bs. {{ number_format($stats['compras_total'], 2) }}</p>
                </div>
                <div class="p-2 bg-orange-500 rounded-full text-white">
                    <i class="fa-solid fa-money-bill-trend-up fa-lg"></i>
                </div>
            </div>
        </x-wire-card>

        <x-wire-card class="bg-emerald-50 border-emerald-200">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-emerald-600 uppercase">Ventas</p>
                    <p class="text-xl font-black text-emerald-900">Bs. {{ number_format($stats['ventas_total'], 2) }}</p>
                </div>
                <div class="p-2 bg-emerald-500 rounded-full text-white">
                    <i class="fa-solid fa-hand-holding-dollar fa-lg"></i>
                </div>
            </div>
        </x-wire-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- AI Projection Chart -->
        <div class="lg:col-span-2">
            <x-wire-card>
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="text-base font-bold text-gray-800">
                            Proyecciones de Demanda (IA - Scikit-Learn / FastAPI)
                        </h2>
                        <p class="text-xs text-gray-500" id="modelo-info-text">
                            Modelo: Random Forest &bull; Validación temporal walk-forward
                        </p>
                    </div>
                    <!-- Product Selector -->
                    <div>
                        <select id="producto-selector" class="text-xs font-semibold border-gray-300 rounded-lg shadow-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 py-1.5 px-3 text-gray-700">
                            @foreach($ai_projections as $idx => $proy)
                                <option value="{{ $idx }}">{{ $proy['producto'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="h-80">
                    <canvas id="demandChart"></canvas>
                </div>

                <div class="mt-4 p-3 bg-blue-50 rounded-lg border border-blue-100 flex items-start gap-3">
                    <i class="fa-solid fa-circle-info text-blue-500 mt-1"></i>
                    <p class="text-xs text-blue-800 leading-relaxed" id="explicacion-ia-box">
                        Las líneas punteadas representan estimaciones proyectadas a 3 meses ponderando el histórico de movimientos y los factores estacionales de El Alto (gestión escolar, ferias y fin de año).
                    </p>
                </div>
            </x-wire-card>
        </div>

        <!-- Recent Purchases -->
        <div>
            <x-wire-card title="Compras Recientes">
                <div class="space-y-4">
                    @forelse($recent_purchases as $compra)
                        <div class="flex items-center justify-between p-3 bg-white rounded-lg border border-gray-100 shadow-sm">
                            <div>
                                <p class="text-sm font-bold text-gray-800">{{ $compra->Proveedores->nombre }}</p>
                                <p class="text-xs text-gray-500">{{ $compra->Almacenes->nombre }} | {{ $compra->serie }}-{{ $compra->correlativo }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-black text-blue-600">Bs. {{ number_format($compra->total, 2) }}</p>
                                <p class="text-[10px] text-gray-400 uppercase font-bold">{{ \Carbon\Carbon::parse($compra->fecha)->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-center text-gray-500 italic py-4">No hay compras registradas en esta sede</p>
                    @endforelse
                </div>
                <x-slot name="footer">
                    <div class="flex justify-center">
                        <x-wire-button href="{{ route('admin.compras.index') }}" flat label="Ver todas las compras" />
                    </div>
                </x-slot>
            </x-wire-card>
        </div>
    </div>

    <!-- AI Conversational Assistant Section -->
    <div class="bg-white rounded-xl border border-gray-200 p-5 shadow-sm mb-6">
        <div class="flex items-center gap-3 mb-4">
            <div class="p-2 bg-purple-50 text-purple-600 rounded-lg border border-purple-100">
                <i class="fa-solid fa-brain fa-lg"></i>
            </div>
            <div>
                <h3 class="text-sm font-bold text-gray-800">Asistente Inteligente de Inventario (Gemini / AI-Engine)</h3>
                <p class="text-xs text-gray-500">Realice consultas analíticas sobre existencias, compras o proyecciones en lenguaje natural.</p>
            </div>
        </div>

        <form id="form-asistente" class="flex flex-col sm:flex-row gap-3">
            <div class="flex-1 relative">
                <input type="text" id="asistente-input" required
                    placeholder="Ejemplo: ¿Cómo se calculan las proyecciones para el inicio de gestión escolar?"
                    class="w-full text-xs rounded-lg border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500 py-2.5 px-3 text-gray-700 bg-gray-50" />
            </div>
            <button type="submit" id="asistente-btn"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-paper-plane"></i> Consultar
            </button>
        </form>

        <div id="asistente-respuesta-card" class="hidden mt-4 p-4 bg-purple-50/70 border border-purple-200 rounded-lg">
            <div class="flex items-start gap-2.5">
                <i class="fa-solid fa-robot text-purple-600 mt-0.5"></i>
                <div class="flex-1 text-xs text-purple-950 leading-relaxed font-medium" id="asistente-respuesta-texto">
                </div>
            </div>
        </div>
    </div>

    @push('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('demandChart').getContext('2d');
            const proyeccionesData = @json($ai_projections);
            let chartInstance = null;

            function renderChartForIndex(index) {
                if (!proyeccionesData || proyeccionesData.length === 0) return;
                const p = proyeccionesData[index];
                if (!p) return;

                const labels = p.labels;
                const hist = p.historico;
                const proy = p.proyeccion;
                const limInf = p.limite_inferior || proy.map(v => (v * 0.9).toFixed(2));
                const limSup = p.limite_superior || proy.map(v => (v * 1.1).toFixed(2));

                document.getElementById('modelo-info-text').textContent = 
                    `Modelo: ${p.modelo} • Margen de Error (MAPE): ${p.mape}% • Validación Walk-Forward`;

                const chartData = {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Ventas Reales',
                            data: [...hist, null, null, null],
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.1)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2
                        },
                        {
                            label: 'Proyección IA',
                            data: [...Array(hist.length - 1).fill(null), hist[hist.length - 1], ...proy],
                            borderColor: 'rgb(147, 51, 234)',
                            backgroundColor: 'transparent',
                            borderDash: [5, 5],
                            borderWidth: 2,
                            tension: 0.35
                        },
                        {
                            label: 'Límite Superior (IC 80%)',
                            data: [...Array(hist.length - 1).fill(null), hist[hist.length - 1], ...limSup],
                            borderColor: 'rgba(147, 51, 234, 0.3)',
                            backgroundColor: 'transparent',
                            borderDash: [2, 2],
                            borderWidth: 1,
                            pointRadius: 0
                        },
                        {
                            label: 'Límite Inferior (IC 80%)',
                            data: [...Array(hist.length - 1).fill(null), hist[hist.length - 1], ...limInf],
                            borderColor: 'rgba(147, 51, 234, 0.3)',
                            backgroundColor: 'rgba(147, 51, 234, 0.05)',
                            fill: '-1',
                            borderDash: [2, 2],
                            borderWidth: 1,
                            pointRadius: 0
                        }
                    ]
                };

                if (chartInstance) {
                    chartInstance.destroy();
                }

                chartInstance = new Chart(ctx, {
                    type: 'line',
                    data: chartData,
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } },
                            tooltip: { mode: 'index', intersect: false }
                        },
                        scales: {
                            y: { beginAtZero: true, title: { display: true, text: 'Unidades Físicas' } }
                        }
                    }
                });
            }

            renderChartForIndex(0);

            document.getElementById('producto-selector').addEventListener('change', function (e) {
                renderChartForIndex(parseInt(e.target.value));
            });

            // Asistente Handler
            const formAsistente = document.getElementById('form-asistente');
            const inputAsistente = document.getElementById('asistente-input');
            const btnAsistente = document.getElementById('asistente-btn');
            const cardRespuesta = document.getElementById('asistente-respuesta-card');
            const textoRespuesta = document.getElementById('asistente-respuesta-texto');

            formAsistente.addEventListener('submit', async function (e) {
                e.preventDefault();
                const pregunta = inputAsistente.value.trim();
                if (!pregunta) return;

                btnAsistente.disabled = true;
                btnAsistente.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Analizando...';
                cardRespuesta.classList.remove('hidden');
                textoRespuesta.textContent = 'Procesando consulta con el motor analítico...';

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const res = await fetch('{{ route("admin.asistente.consultar") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ pregunta: pregunta })
                    });
                    const data = await res.json();
                    textoRespuesta.textContent = data.respuesta || 'Sin respuesta disponible.';
                } catch (err) {
                    textoRespuesta.textContent = 'No se pudo comunicar con el asistente en este momento.';
                } finally {
                    btnAsistente.disabled = false;
                    btnAsistente.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Consultar';
                }
            });
        });
    </script>
    @endpush

</x-admin-layout>
