<x-admin-layout 
tittle="Dashboard Inteligente | Inventario"
:breadcrumbs="[
    [
        'name' => 'Dashboard',
    ]
]">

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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- AI Projection Chart -->
        <div class="lg:col-span-2">
            <x-wire-card title="Proyecciones de Demanda (IA - LSTM/Random Forest)">
                <div class="h-80">
                    <canvas id="demandChart"></canvas>
                </div>
                <div class="mt-4 p-3 bg-blue-50 rounded border border-blue-100 flex items-start gap-3">
                    <i class="fa-solid fa-circle-info text-blue-500 mt-1"></i>
                    <p class="text-xs text-blue-800">
                        Los datos sombreados representan proyecciones generadas por el modelo predictivo basadas en 12 meses de historial de movimientos.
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
                        <p class="text-center text-gray-500 italic py-4">No hay compras registradas</p>
                    @endforelse
                </div>
                <x-slot name="footer">
                    <div class="flex justify-center">
                        <x-wire-button href="{{ route('admin.compras.index') }}" flat label="Ver todas las compras" />
                    </div>
                </x-slot>
            </x-card>
        </div>
    </div>

    @push('js')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const ctx = document.getElementById('demandChart').getContext('2d');
            const data = @json($ai_projections);
            
            // For demo, we use the first product's data
            const productData = data[0];
            const labels = productData.labels;
            const historical = productData.historico;
            const projections = productData.proyeccion;

            // Combine historical and projection for the chart
            // We pad historical with nulls for the projection part and vice versa
            const chartData = {
                labels: labels,
                datasets: [
                    {
                        label: 'Ventas Reales',
                        data: [...historical, null, null, null],
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Proyección IA',
                        data: [...Array(historical.length - 1).fill(null), historical[historical.length-1], ...projections],
                        borderColor: 'rgb(147, 51, 234)',
                        backgroundColor: 'rgba(147, 51, 234, 0.1)',
                        borderDash: [5, 5],
                        fill: true,
                        tension: 0.4
                    }
                ]
            };

            new Chart(ctx, {
                type: 'line',
                data: chartData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: { mode: 'index', intersect: false }
                    },
                    scales: {
                        y: { beginAtZero: true, title: { display: true, text: 'Unidades' } }
                    }
                }
            });
        });
    </script>
    @endpush

</x-admin-layout>
