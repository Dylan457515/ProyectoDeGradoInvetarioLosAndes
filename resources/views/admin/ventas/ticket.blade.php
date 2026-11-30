<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante de venta {{ $venta->serie }}-{{ $venta->correlativo }}</title>
    <style>
        @page { margin: 2mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #edf2f6; }
        .ticket { width: {{ $identidad['ticket'] }}mm; margin: 0 auto; padding: 3mm; background: #fff; color: #182231; font: 10px Arial, sans-serif; }
        header, footer { text-align: center; }
        header { border-top: 3px solid {{ $identidad['color'] }}; padding-top: 7px; }
        h1 { font-size: 14px; margin: 4px 0; }
        p { margin: 4px 0; overflow-wrap: anywhere; }
        .logo { width: 48px; height: 48px; }
        .datos { border-block: 1px dashed #8895a3; padding: 5px 0; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 2px; text-align: left; vertical-align: top; border-bottom: 1px solid #d4dce5; }
        .numero { text-align: right; white-space: nowrap; }
        .total { text-align: right; font-size: 12px; margin: 10px 0; }
        .acciones { display: flex; gap: 12px; justify-content: center; align-items: center; margin: 18px auto; font: 14px Arial, sans-serif; }
        button { border: 0; border-radius: 6px; background: #17324d; color: #fff; padding: 9px 13px; cursor: pointer; }
        @media print { body { background: #fff; } .acciones { display: none; } .ticket { width: 100%; max-width: {{ $identidad['ticket'] }}mm; } tr { break-inside: avoid; } }
    </style>
</head>
<body>
    <div class="acciones">
        <a href="{{ route('admin.ventas.show', $venta) }}">Volver a la venta</a>
        <button type="button" onclick="window.print()">Imprimir comprobante de {{ $identidad['ticket'] }} mm</button>
    </div>
    <main class="ticket">
        <header>
            @if($logo)<img src="{{ route('marca.logo') }}" class="logo" alt="">@endif
            <h1>{{ $identidad['empresa'] }}</h1>
            @if($identidad['nit'])<p>NIT {{ $identidad['nit'] }}</p>@endif
            @if($identidad['direccion'])<p>{{ $identidad['direccion'] }}</p>@endif
            @if($identidad['telefono'])<p>{{ $identidad['telefono'] }}</p>@endif
        </header>
        <div class="datos">
            <p><strong>Comprobante de venta {{ $venta->serie }}-{{ $venta->correlativo }}</strong></p>
            <p>{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y H:i') }} · {{ $venta->Almacenes->nombre }}</p>
            <p>Cliente {{ $venta->cliente?->nombre }} · {{ $venta->cliente?->numero_documento }}</p>
        </div>
        <table>
            <thead><tr><th>Cant.</th><th>Artículo</th><th class="numero">P. U.</th><th class="numero">Importe</th></tr></thead>
            <tbody>
                @foreach($venta->detalles as $detalle)
                    <tr><td>{{ $detalle->cantidad }}</td><td>{{ $detalle->producto?->nombre }}</td>
                        <td class="numero">{{ number_format($detalle->precio, 2) }}</td>
                        <td class="numero">{{ number_format($detalle->subtotal, 2) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <p class="total"><strong>Total Bs. {{ number_format($venta->total, 2) }}</strong></p>
        <footer>
            <img src="{{ $qr }}" alt="QR con referencia de venta" width="72" height="72">
            <p>{{ $identidad['pie'] }}</p>
        </footer>
    </main>
</body>
</html>
