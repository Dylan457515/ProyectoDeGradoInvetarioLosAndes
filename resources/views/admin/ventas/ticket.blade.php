<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de Venta - {{ $venta->serie }}-{{ $venta->correlativo }}</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .ticket-box {
                box-shadow: none !important;
                border: none !important;
                width: 80mm !important;
                max-width: 80mm !important;
                margin: 0 auto !important;
            }
        }
        .ticket-box {
            width: 80mm;
            max-width: 80mm;
            font-family: 'Courier New', Courier, monospace;
        }
    </style>
</head>
<body class="bg-gray-100 flex flex-col items-center justify-start min-h-screen py-8 text-gray-800">

    <!-- Barra Superior de Control (No imprimible) -->
    <div class="no-print mb-6 flex gap-3">
        <a href="{{ route('admin.ventas.show', $venta->id) }}"
            class="px-4 py-2 bg-gray-600 hover:bg-gray-700 text-white font-bold text-xs rounded-lg shadow transition flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i> Volver a Detalles
        </a>
        <button onclick="window.print()"
            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs rounded-lg shadow transition flex items-center gap-2">
            <i class="fa-solid fa-print"></i> Imprimir Ticket Térmico
        </button>
    </div>

    <!-- Contenedor del Ticket Térmico (80mm) -->
    <div class="ticket-box bg-white p-4 rounded-lg border border-gray-300 shadow-lg text-[11px] leading-tight">
        <!-- Encabezado de la Empresa -->
        <div class="text-center pb-2 border-b border-dashed border-gray-400">
            <h1 class="font-extrabold text-xs uppercase tracking-wide">
                {{ \App\Models\ConfiguracionesSistema::obtener('empresa.razon_social', 'Comercial Los Andes S.R.L.') }}
            </h1>
            <p class="text-[10px] text-gray-600 font-semibold mt-0.5">
                {{ \App\Models\ConfiguracionesSistema::obtener('empresa.nombre_sistema', 'Control') }}
            </p>
            <p class="text-[9px] text-gray-500 mt-1">
                NIT: {{ \App\Models\ConfiguracionesSistema::obtener('empresa.nit', '1020304050') }}
            </p>
            <p class="text-[9px] text-gray-500">
                {{ \App\Models\ConfiguracionesSistema::obtener('empresa.direccion', 'Av. 6 de Marzo #123, El Alto') }}
            </p>
            <p class="text-[9px] text-gray-500">
                Tel: {{ \App\Models\ConfiguracionesSistema::obtener('empresa.telefono', '(+591) 2-284050') }}
            </p>
            <p class="text-[9px] font-bold text-gray-700 mt-1 uppercase">
                Sede: {{ $venta->Almacenes ? $venta->Almacenes->nombre : 'Casa Matriz' }}
            </p>
        </div>

        <!-- Datos del Comprobante -->
        <div class="py-2 border-b border-dashed border-gray-400 space-y-1 text-[10px]">
            <div class="flex justify-between">
                <span class="font-bold">COMPROBANTE:</span>
                <span>{{ $venta->tipo_comprobante == 1 ? 'FACTURA' : 'NOTA DE ENTREGA' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="font-bold">NÚMERO:</span>
                <span class="font-mono font-bold">{{ $venta->serie }}-{{ str_pad($venta->correlativo, 6, '0', STR_PAD_LEFT) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="font-bold">FECHA/HORA:</span>
                <span>{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between">
                <span class="font-bold">SEÑOR(ES):</span>
                <span class="truncate max-w-[130px] font-semibold">{{ $venta->cliente ? $venta->cliente->nombre : 'Sin Nombre' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="font-bold">NIT / C.I.:</span>
                <span>{{ $venta->cliente ? $venta->cliente->numero_documento : '0' }}</span>
            </div>
        </div>

        <!-- Detalle de Artículos -->
        <div class="py-2 border-b border-dashed border-gray-400">
            <table class="w-full text-left text-[10px]">
                <thead>
                    <tr class="border-b border-gray-300 font-bold">
                        <th class="pb-1">Cant.</th>
                        <th class="pb-1">Descripción</th>
                        <th class="pb-1 text-right">P.U.</th>
                        <th class="pb-1 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($venta->detalles as $det)
                        <tr>
                            <td class="py-1 font-bold">{{ $det->cantidad }}</td>
                            <td class="py-1 pr-1 truncate max-w-[90px]">{{ $det->producto ? $det->producto->nombre : 'Artículo' }}</td>
                            <td class="py-1 text-right font-mono">{{ number_format($det->precio, 2) }}</td>
                            <td class="py-1 text-right font-mono font-bold">{{ number_format($det->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Total y Moneda -->
        <div class="py-2 border-b border-dashed border-gray-400 space-y-1">
            <div class="flex justify-between text-xs font-extrabold">
                <span>TOTAL A PAGAR:</span>
                <span class="font-mono">Bs. {{ number_format($venta->total, 2) }}</span>
            </div>
            <p class="text-[9px] text-gray-500 italic mt-0.5">
                Son: {{ number_format($venta->total, 2) }} Bolivianos
            </p>
        </div>

        <!-- Código QR Formal y Verificación -->
        <div class="pt-3 pb-2 text-center flex flex-col items-center">
            @php
                $qrData = urlencode("VENTA:{$venta->serie}-{$venta->correlativo}|TOTAL:{$venta->total}|FECHA:{$venta->fecha}|NIT:".\App\Models\ConfiguracionesSistema::obtener('empresa.nit', '1020304050'));
            @endphp
            <!-- Generación de QR mediante API SVG pública de soporte estándar -->
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=110x110&data={{ $qrData }}"
                alt="Código QR de Verificación"
                class="w-24 h-24 border border-gray-200 p-1 rounded bg-white my-1" />
            <p class="text-[8px] text-gray-500 font-mono tracking-tighter">
                CÓDIGO DE CONTROL TRIBUTARIO / KÁRDEX
            </p>
        </div>

        <!-- Pie de Ticket Dinámico -->
        <div class="pt-2 text-center text-[9px] text-gray-500 border-t border-dashed border-gray-400 space-y-0.5">
            <p class="font-bold">
                {{ \App\Models\ConfiguracionesSistema::obtener('impresion.pie_ticket', 'Gracias por su preferencia.') }}
            </p>
            <p class="text-[8px]">
                {{ \App\Models\ConfiguracionesSistema::obtener('empresa.lema', 'Sistema Inteligente de Inventarios') }}
            </p>
        </div>
    </div>

</body>
</html>
