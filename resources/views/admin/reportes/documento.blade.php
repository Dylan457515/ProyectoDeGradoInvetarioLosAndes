<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} | {{ $identidad['nombre'] }}</title>
    <style>
        @page { size: {{ $identidad['papel'] }} {{ $horizontal ? 'landscape' : 'portrait' }}; margin: 14mm 12mm 17mm; }
        * { box-sizing: border-box; }
        body { font: 10pt 'DejaVu Sans', Arial, sans-serif; color: #172b40; margin: 0; }
        .documento { width: 100%; }
        .cabecera { border-top: 5px solid {{ $identidad['color'] }}; padding: 14px 0 11px; border-bottom: 1px solid #cbd7e3; }
        .logo { float: right; width: 62px; height: 62px; margin-left: 12px; }
        h1 { font-size: 21pt; margin: 0 0 5px; letter-spacing: -0.35px; }
        p { margin: 4px 0; overflow-wrap: anywhere; }
        .meta { color: #40586f; font-size: 8.5pt; }
        .resumen { background: #edf3f8; padding: 9px 10px; margin: 13px 0; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: {{ $horizontal ? '8' : '9' }}pt; }
        th { padding: 7px 6px; text-align: left; background: #17324d; color: #fff; }
        td { word-wrap: break-word; padding: 5px 6px; vertical-align: top; border-bottom: 1px solid #dce5ee; }
        tr:nth-child(even) td { background: #f4f7fa; }
        .numero { text-align: right; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        .pie { margin-top: 16px; color: #40586f; font-size: 8pt; }
        @media screen {
            body { background: #eaf0f5; padding: 24px; }
            .documento { max-width: 1120px; margin: auto; padding: 26px; background: white; border-radius: 12px; overflow-x: auto; }
            .acciones { max-width: 1120px; margin: 0 auto 12px; }
            button { background: #17324d; color: white; border: 0; padding: 10px 16px; border-radius: 6px; font-weight: 600; cursor: pointer; }
        }
        @media print { .acciones { display: none; } body { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
    </style>
</head>
<body>
    @if($paraImprimir)
        <div class="acciones"><button type="button" onclick="window.print()">Imprimir</button></div>
    @endif
    <article class="documento">
        <header class="cabecera">
            @if($logo)<img class="logo" src="data:image/png;base64,{{ base64_encode($logo) }}" alt="">@endif
            <h1>{{ $titulo }}</h1>
            <p><strong>{{ $identidad['empresa'] }}</strong></p>
            @php
                $contacto = array_filter([$identidad['nit'] ? 'NIT '.$identidad['nit'] : '', $identidad['direccion'], $identidad['telefono']]);
            @endphp
            @if($contacto)<p class="meta">{{ implode(' | ', $contacto) }}</p>@endif
            <p class="meta">Emitido el {{ $emitido }} · {{ $contexto }}</p>
        </header>
        <p class="resumen"><strong>{{ count($filas) }} registros</strong>@if($total) · {{ $total }}@endif</p>
        @php
            $peso = array_sum(array_column($columnas, 2));
        @endphp
        <table>
            <thead><tr>
                @foreach($columnas as [$etiqueta,$tipo,$ancho])
                    <th scope="col" style="width:{{ round($ancho / $peso * 100, 2) }}%" @class(['numero' => in_array($tipo, ['entero','dinero','costo'])])>{{ $etiqueta }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($filas as $fila)
                    <tr>
                        @foreach($fila as $i => $valor)
                            @php
                                $tipo = $columnas[$i][1];
                            @endphp
                            <td @class(['numero' => in_array($tipo, ['entero','dinero','costo'])])>{{ match ($tipo) {
                                'fecha' => $valor->format('d/m/Y H:i'), 'dinero' => number_format($valor, 2), 'costo' => number_format($valor, 4), default => $valor
                            } }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columnas) }}">Sin registros para estos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($identidad['pie'])<p class="pie">{{ $identidad['pie'] }}</p>@endif
    </article>
    @if($paraImprimir)<script>window.addEventListener('load', () => window.print(), {once:true});</script>@endif
</body>
</html>
